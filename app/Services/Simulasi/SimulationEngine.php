<?php

namespace App\Services\Simulasi;

use Carbon\CarbonImmutable;

class SimulationEngine
{
    public function baseline(array $records, int $months = 12): array
    {
        $fixed = $this->rows($records, 'Biaya_Tetap');
        $variable = $this->rows($records, 'Biaya_Variabel');
        $rooms = array_values(array_filter($this->rows($records, 'Kamar'), fn ($r) => ($r['status'] ?? 'Aktif') === 'Aktif'));
        $contracts = $this->rows($records, 'Kontrak_Penghuni');
        $periods = array_slice($fixed, -$months);
        $monthly = [];
        foreach ($periods as $cost) {
            $period = substr((string) ($cost['Bulan'] ?? ''), 0, 7);
            if (!$period) continue;
            $start = CarbonImmutable::parse($period.'-01')->startOfMonth();
            $end = $start->endOfMonth();
            $active = [];
            foreach ($contracts as $contract) {
                if (($contract['tgl_mulai'] ?? '9999') > $end->format('Y-m-d') || ($contract['tgl_selesai'] ?? '0000') < $start->format('Y-m-d')) continue;
                $roomId = $contract['id_kamar'] ?? null;
                if ($roomId !== null && (!isset($active[$roomId]) || ($contract['tgl_mulai'] ?? '') > ($active[$roomId]['tgl_mulai'] ?? ''))) $active[$roomId] = $contract;
            }
            $active = array_values($active);
            $occupied = count($active);
            $rent = array_sum(array_map(fn ($c) => (int) ($c['tarif_per_bulan'] ?? 0), $active));
            $var = collect($variable)->first(fn ($v) => str_starts_with((string) ($v['Bulan'] ?? ''), $period));
            $vCost = (int) ($var['Total biaya variabel'] ?? 0);
            $fixedCost = (int) ($cost['Total biaya tetap'] ?? 0);
            $monthly[] = [
                'month'=>$period, 'occupied'=>$occupied, 'occupancy'=>count($rooms) ? $occupied / count($rooms) : 0,
                'rent'=>$rent, 'fixed'=>$fixedCost, 'variable'=>$vCost, 'profit'=>$rent - $fixedCost - $vCost,
                'margin'=>$rent ? ($rent - $fixedCost - $vCost) / $rent : 0,
            ];
        }
        $count = count($monthly);
        $occupied = array_sum(array_column($monthly, 'occupied'));
        $rent = array_sum(array_column($monthly, 'rent'));
        $fix = array_sum(array_column($monthly, 'fixed'));
        $var = array_sum(array_column($monthly, 'variable'));
        $due = $renewed = $new = 0; $renewalByMonth = []; $durations = []; $gaps = []; $contractByRoom = [];
        $periodStart = $periods ? substr((string) $periods[0]['Bulan'],0,7).'-01' : '9999-01-01';
        $lastPeriod = $periods ? $periods[array_key_last($periods)] : null;
        $periodEnd = $lastPeriod ? CarbonImmutable::parse(substr((string) $lastPeriod['Bulan'],0,7).'-01')->endOfMonth()->format('Y-m-d') : '0000-01-01';
        foreach ($contracts as $c) {
            if (is_numeric($c['durasi_bln'] ?? null)) $durations[] = (int) $c['durasi_bln'];
            if (!empty($c['tgl_mulai']) && !empty($c['tgl_selesai'])) $contractByRoom[$c['id_kamar']][] = $c;
            if (($c['tgl_selesai'] ?? '') >= $periodStart && ($c['tgl_selesai'] ?? '') <= $periodEnd) {
                if (in_array($c['keputusan'] ?? '', ['Diperpanjang','Tidak diperpanjang'], true)) {
                    $due++; $month = substr($c['tgl_selesai'],5,2); $renewalByMonth[$month] ??= ['renewed'=>0,'due'=>0]; $renewalByMonth[$month]['due']++;
                    if ($c['keputusan'] === 'Diperpanjang') { $renewed++; $renewalByMonth[$month]['renewed']++; }
                }
            }
            if (($c['jenis_kontrak'] ?? '') === 'Baru' && ($c['tgl_mulai'] ?? '') >= $periodStart && ($c['tgl_mulai'] ?? '') <= $periodEnd) $new++;
        }
        foreach ($contractByRoom as $history) {
            usort($history, fn ($a,$b) => strcmp($a['tgl_mulai'],$b['tgl_mulai']));
            for ($i=1;$i<count($history);$i++) {
                $gap=CarbonImmutable::parse($history[$i-1]['tgl_selesai'])->diffInDays(CarbonImmutable::parse($history[$i]['tgl_mulai']),false)-1;
                if ($gap>0) $gaps[]=$gap;
            }
        }
        $avgOcc = $count ? $occupied / $count : 0;
        $avgRentPerOccupied = $occupied ? $rent / $occupied : 0;
        $varPerOccupied = $occupied ? $var / $occupied : 0;
        $fixedAvg = $count ? $fix / $count : 0;
        $durationHistogram=[];foreach($durations as $duration)$durationHistogram[$duration]=($durationHistogram[$duration]??0)+1;ksort($durationHistogram);
        $breakEven = ($avgRentPerOccupied > $varPerOccupied && count($rooms))
            ? $fixedAvg / (($avgRentPerOccupied - $varPerOccupied) * count($rooms)) : null;
        return [
            'months'=>$count,'room_count'=>count($rooms),'occupancy'=>$count && count($rooms) ? $avgOcc / count($rooms) : 0,
            'average_occupied'=>$avgOcc,'renewal_rate'=>$due ? $renewed / $due : null,'renewals'=>$renewed,'due'=>$due,
            'new_tenants_per_month'=>$count ? $new / $count : 0,'average_rent'=>$avgRentPerOccupied,
            'fixed_cost'=>$fixedAvg,'variable_cost_per_occupied'=>$varPerOccupied,
            'operating_profit'=>$count ? ($rent-$fix-$var)/$count : 0,'margin'=>$rent ? ($rent-$fix-$var)/$rent : 0,
            'break_even_occupancy'=>$breakEven,'monthly'=>$monthly,
            'contract_durations'=>$durations,'contract_duration_distribution'=>$durationHistogram,'average_contract_months'=>$durations ? array_sum($durations)/count($durations) : null,
            'average_vacancy_gap_days'=>$gaps ? array_sum($gaps)/count($gaps) : null,
            'seasonal_renewal'=>array_map(fn($v)=>$v['due']?$v['renewed']/$v['due']:null,$renewalByMonth),
            'warnings'=>$count < 12 ? ['Data historis kurang dari 12 bulan; respons penghuni menggunakan parameter bawaan.'] : [],
        ];
    }

    public function stress(array $base, float $occupancyDrop, float $fixedIncrease, float $variableIncrease): array
    {
        $rooms = (int) $base['room_count']; $occ = max(0, min(1, (float) $base['occupancy'] - $occupancyDrop));
        $occupied = $rooms * $occ;
        $revenue = (int) round($occupied * $base['average_rent']);
        $fixed = (int) round($base['fixed_cost'] * (1 + $fixedIncrease));
        $variable = (int) round($occupied * $base['variable_cost_per_occupied'] * (1 + $variableIncrease));
        $profit = $revenue - $fixed - $variable;
        return ['revenue'=>$revenue,'profit'=>$profit,'margin'=>$revenue ? $profit/$revenue : 0,
            'delta'=>$profit-(int)$base['operating_profit'],'break_even_distance'=>$base['break_even_occupancy'] === null ? null : $occ-$base['break_even_occupancy'],
            'minimum_rooms_to_break_even'=>$base['average_rent'] > $base['variable_cost_per_occupied'] ? (int) ceil($fixed/($base['average_rent']-$base['variable_cost_per_occupied'])) : null,
            'sensitivity'=>$this->sensitivity($base)];
    }

    public function rentIncrease(array $base, array $records, float $increase, string $segment, string $response, int $seed): array
    {
        $config = config('simulasi'); [$renewalDelta,$newDelta] = $this->rentResponse($records,$increase,$response,$config);
        $cohorts=$this->cohorts($base,$records); $baseRenewal=$base['months']<12?$config['fallback_renewal_rate']:($base['renewal_rate']??$config['fallback_renewal_rate']);
        $projection=$this->projectRent($base,$cohorts,$increase,$segment,$renewalDelta,$base['new_tenants_per_month']*(1+$newDelta),$records);
        $without=$this->projectRent($base,$cohorts,0,'semua',0,$base['new_tenants_per_month'],$records);
        $samples=[];
        for($i=0;$i<$config['monte_carlo_iterations'];$i++) {
            $sample=$this->projectRent($base,$cohorts,$increase,$segment,$renewalDelta,$base['new_tenants_per_month']*(1+$newDelta),$records,$seed+$i);
            $samples[]=$sample[array_key_last($sample)]['profit'];
        }
        $competitors=array_values(array_filter($this->rows($records,'Kompetitor_3km'),fn($r)=>(int)($r['harga_bulanan']??0)>0 && ($segment==='semua'||(($segment==='AC')?($r['ada_ac']??'')==='Ya':($r['ada_ac']??'')==='Tidak'))));
        $competitorPrices=array_map(fn($r)=>(int)$r['harga_bulanan'],$competitors); sort($competitorPrices);
        $targetType=$segment==='semua'?'AC':$segment; $newRate=($segment==='semua'?$base['average_rent']:$this->segmentRent($records,$targetType,$base['average_rent']))*(1+$increase);
        $maxProfit=null;
        for($step=0;$step<=$config['rent_increase_search_steps'];$step++) { $testIncrease=$config['maximum_rent_increase']*$step/$config['rent_increase_search_steps']; [$testRenewal,$testNew]=$this->rentResponse($records,$testIncrease,$response,$config); $candidate=$this->projectRent($base,$cohorts,$testIncrease,$segment,$testRenewal,$base['new_tenants_per_month']*(1+$testNew),$records); if(end($candidate)['profit']>=end($without)['profit'])$maxProfit=$testIncrease; }
        sort($samples);
        return ['projection'=>$projection,'baseline_projection'=>$without,'range'=>$this->percentiles($samples),'assumptions'=>['penyesuaian_perpanjangan'=>$renewalDelta,'perubahan_penghuni_baru'=>$newDelta,'jumlah_iterasi'=>$config['monte_carlo_iterations'],'seed'=>$seed,'tarif_berubah_saat'=>'kontrak diperpanjang atau penghuni baru masuk','durasi_kontrak_rata_rata'=>$base['average_contract_months'],'jeda_kosong_rata_rata_hari'=>$base['average_vacancy_gap_days']],
            'maximum_profitable_increase'=>$maxProfit,'proposed_average_rent'=>(int)round($newRate),
            'competitor'=>['count'=>count($competitorPrices),'median'=>$this->quantile($competitorPrices,.5),'q1'=>$this->quantile($competitorPrices,.25),'q3'=>$this->quantile($competitorPrices,.75),'warning'=>count($competitorPrices)<5?'Sampel kompetitor kurang dari 5.':($maxProfit!==null && $this->quantile($competitorPrices,.75)!==null && $newRate>$this->quantile($competitorPrices,.75)?'Tarif hasil simulasi berada di atas kuartil ketiga kompetitor.':null)]];
    }

    public function renovation(array $base, array $records, array $parameters, int $seed, float $discountRate=0): array
    {
        $package=$parameters['package']??'kosmetik'; $p=$this->renovationDefaults($records,$package);
        $rent=$this->roomRent($records,$parameters['room_id']??null,$base['average_rent']);
        if(isset($parameters['cost_min'],$parameters['cost_mode'],$parameters['cost_max']))$p['cost']=[(int)$parameters['cost_min'],(int)$parameters['cost_mode'],(int)$parameters['cost_max']];
        if(isset($parameters['vacancy_min'],$parameters['vacancy_mode'],$parameters['vacancy_max']))$p['empty_days']=[(int)$parameters['vacancy_min'],(int)$parameters['vacancy_mode'],(int)$parameters['vacancy_max']];
        if(isset($parameters['premium_min'],$parameters['premium_mode'],$parameters['premium_max']))$p['premium']=[(float)$parameters['premium_min']/100,(float)$parameters['premium_mode']/100,(float)$parameters['premium_max']/100];
        $cost=(int)round($this->triangular($p['cost'],$seed,1)); $days=$this->triangular($p['empty_days'],$seed,2); $premium=$this->triangular($p['premium'],$seed,3);
        $lost=(int)round($rent*$days/config('simulasi.days_per_month')); $additional=(int)round($rent*$premium);
        $total=$cost+$lost; $payback=$additional>0?$total/$additional:null;
        $roi=[]; foreach(config('simulasi.renovation_roi_periods') as $year) $roi[$year]=$total ? (($additional*$year)-$total)/$total : null;
        $npv=0; for($month=1;$month<=config('simulasi.renovation_npv_months');$month++) $npv += $additional/pow(1+$discountRate/12,$month);
        $npv-=$total; $samples=[]; for($i=0;$i<config('simulasi.monte_carlo_iterations');$i++) {
            $sampleCost=$this->triangular($p['cost'],$seed+$i,1);$sampleDays=$this->triangular($p['empty_days'],$seed+$i,2);$samplePremium=$this->triangular($p['premium'],$seed+$i,3);
            $sampleTotal=$sampleCost+$rent*$sampleDays/config('simulasi.days_per_month');$samples[]=(int)round($samplePremium*$rent*12-$sampleTotal);
        } sort($samples);
        return ['room_id'=>$parameters['room_id']??null,'cost'=>$cost,'vacancy_days'=>(int)round($days),'lost_income'=>$lost,'total_cost'=>$total,'monthly_gain'=>$additional,'payback_months'=>$payback,'roi'=>$roi,'npv_36'=>$npv,'range'=>$this->percentiles($samples),'assumptions'=>['package'=>$package,'room_id'=>$parameters['room_id']??null,'room_rent'=>$rent,'triangle'=>$p,'discount_rate'=>$discountRate,'seed'=>$seed]];
    }

    public function renovationDefaults(array $records,string $package):array
    {
        $config=config('simulasi.renovation');return $this->renovationParameters($records,$package)??$config[$package]??$config['kosmetik'];
    }

    private function rows(array $records,string $sheet):array { return array_map(fn($r)=>$r['data']??$r,$records[$sheet]??[]); }
    private function cohorts(array $base,array $records):array
    {
        $last=$base['monthly']?end($base['monthly'])['month']:null; if(!$last)return [];
        $month=CarbonImmutable::parse($last.'-01'); $roomTypes=[];
        foreach($this->rows($records,'Kamar') as $room)$roomTypes[$room['id_kamar']]=$room['tipe']??'AC';
        $currentByRoom=[];
        foreach($this->rows($records,'Kontrak_Penghuni') as $contract) {
            if(($contract['tgl_mulai']??'')>$month->endOfMonth()->format('Y-m-d')||($contract['tgl_selesai']??'')<$month->startOfMonth()->format('Y-m-d'))continue;
            $roomId=$contract['id_kamar']??null;
            if($roomId===null||isset($currentByRoom[$roomId])&&($contract['tgl_mulai']??'')<=($currentByRoom[$roomId]['tgl_mulai']??''))continue;
            $currentByRoom[$roomId]=$contract;
        }
        $cohorts=[];
        foreach($currentByRoom as $contract) {
            $end=CarbonImmutable::parse(substr($contract['tgl_selesai'],0,7).'-01');
            $remaining=max(0,($end->year-$month->year)*12+$end->month-$month->month);
            $cohorts[]=['count'=>1.0,'rent'=>(int)$contract['tarif_per_bulan'],'segment'=>$roomTypes[$contract['id_kamar']]??$contract['tipe_kamar']??'AC','remaining'=>$remaining,'duration'=>max(1,(int)($contract['durasi_bln']??12))];
        }
        if(!$cohorts && $base['average_occupied']>0)$cohorts[]=['count'=>$base['average_occupied'],'rent'=>(int)$base['average_rent'],'segment'=>'AC','remaining'=>12,'duration'=>max(1,(int)round($base['average_contract_months']??12))];
        return $cohorts;
    }
    private function projectRent(array $base,array $initial,float $increase,string $segment,float $renewalDelta,float $newTenants,array $records,?int $seed=null):array
    {
        $cohorts=$initial; $projection=[]; $config=config('simulasi'); $shares=$this->roomShares($records); $latest=$base['monthly']?end($base['monthly'])['month']:null;
        for($month=1;$month<=$config['projection_months'];$month++) {
            foreach($cohorts as $index=>&$cohort)if($cohort['remaining']<=0) {
                $calendarMonth=$latest?CarbonImmutable::parse($latest.'-01')->addMonths($month)->format('m'):'01';
                $seasonal=$base['months']<12?$config['fallback_renewal_rate']:($base['seasonal_renewal'][$calendarMonth]??$base['renewal_rate']??$config['fallback_renewal_rate']);
                $renewalProbability=max($config['minimum_renewal_probability'],min($config['maximum_renewal_probability'],$seasonal+$renewalDelta));
                $renewed=$seed===null?$cohort['count']*$renewalProbability:$this->sampleCount($cohort['count'],$renewalProbability,$seed,$month+$index*1000);
                $cohort['count']=$renewed;$cohort['remaining']=$cohort['duration'];
                if($segment==='semua'||$segment===$cohort['segment'])$cohort['rent']=(int)round($cohort['rent']*(1+$increase));
            }
            unset($cohort);
            $occupancy=array_sum(array_column($cohorts,'count')); $arrivals=max(0,$newTenants); $fractional=$seed===null?$arrivals:min($arrivals,(int)$arrivals+($this->random($seed,$month*100000)<($arrivals-(int)$arrivals)?1:0));
            $arrivals=min(max(0,$base['room_count']-$occupancy),$fractional);
            foreach($shares as $type=>$share) {
                $newRent=$this->segmentRent($records,$type,$base['average_rent']);
                $premium=$segment==='semua'||$segment===$type?$increase:0;
                $cohorts[]= ['count'=>$arrivals*$share,'rent'=>(int)round($newRent*(1+$premium)),'segment'=>$type,'remaining'=>max(1,(int)round($base['average_contract_months']??12)),'duration'=>max(1,(int)round($base['average_contract_months']??12))];
            }
            $occupancy=0;$revenue=0;
            foreach($cohorts as $c){$occupancy+=$c['count'];$revenue+=$c['count']*$c['rent'];}
            $profit=$revenue-$base['fixed_cost']-$occupancy*$base['variable_cost_per_occupied'];
            $projection[]=['month'=>$month,'occupancy'=>$base['room_count']?$occupancy/$base['room_count']:0,'revenue'=>(int)round($revenue),'profit'=>(int)round($profit)];
            foreach($cohorts as &$cohort)$cohort['remaining']--;
            unset($cohort); $cohorts=array_values(array_filter($cohorts,fn($c)=>$c['count']>0));
        }
        return $projection;
    }
    private function sampleCount(float $count,float $probability,int $seed,int $key):float
    {
        $success=0;for($i=0;$i<(int)$count;$i++)if($this->random($seed,$key+$i)>1-$probability)$success++;
        $fraction=$count-floor($count);if($fraction>0&&$this->random($seed,$key+99999)<$fraction*$probability)$success++;
        return $success;
    }
    private function segmentRent(array $records,string $segment,float $fallback):float
    {
        $rooms=[];foreach($this->rows($records,'Kamar') as $room)$rooms[$room['id_kamar']]=$room['tipe']??'';
        $contracts=array_values(array_filter($this->rows($records,'Kontrak_Penghuni'),fn($c)=>($rooms[$c['id_kamar']]??$c['tipe_kamar']??'')===$segment));
        $count=count($contracts);return $count?array_sum(array_map(fn($c)=>(int)$c['tarif_per_bulan'],$contracts))/$count:$fallback;
    }
    private function roomRent(array $records,?string $roomId,float $fallback):float
    {
        foreach($this->rows($records,'Kamar') as $room)if(($room['id_kamar']??null)===$roomId)return (int)($room['tarif_normal_per_bulan']??$fallback);
        return $fallback;
    }
    private function rentResponse(array $records,float $increase,string $response,array $fallback):array
    {
        $index=['rendah'=>1,'basis'=>2,'tinggi'=>3][$response]??2; $table=$this->rows($records,'Param_Skenario'); $choices=[];
        foreach($table as $row){$cells=$row['cells']??[];if(isset($cells[0])&&is_numeric($cells[0]))$choices[]=$cells;}
        if(!$choices)return [$fallback['renewal_delta'][$response]??0,$fallback['new_tenant_delta'][$response]??0];
        usort($choices,fn($a,$b)=>abs((float)$a[0]-$increase)<=>abs((float)$b[0]-$increase)); $selected=$choices[0];
        return [(float)($selected[$index]??0),(float)($selected[$index+3]??0)];
    }
    private function renovationParameters(array $records,string $package):?array
    {
        $match=['kosmetik'=>'Kosmetik','sedang'=>'Sedang','berat'=>'Berat','tambah_ac'=>'Tambah AC','tambah_kamar_mandi'=>'Tambah kamar mandi dalam'][$package]??'';
        foreach($this->rows($records,'Param_Skenario') as $row){$c=$row['cells']??[];if(!isset($c[0])||!str_starts_with(mb_strtolower((string)$c[0]),mb_strtolower($match)))continue;
            return ['cost'=>[(int)$c[1],(int)$c[2],(int)$c[3]],'empty_days'=>[(int)$c[4],(int)$c[5],(int)$c[6]],'premium'=>[(float)$c[7],(float)$c[8],(float)$c[9]]];
        } return null;
    }
    private function roomShares(array $records):array
    {
        $counts=['AC'=>0,'Non-AC'=>0];foreach($this->rows($records,'Kamar') as $room)if(isset($counts[$room['tipe']??'']))$counts[$room['tipe']]++;
        $total=array_sum($counts);return $total?array_filter(array_map(fn($n)=>$n/$total,$counts)):['AC'=>1.0];
    }
    private function sensitivity(array $b):array { $out=[]; foreach(config('simulasi.stress_occupancy_steps') as $drop) foreach(config('simulasi.stress_cost_steps') as $cost) $out[]=['occupancy_drop'=>$drop,'cost_increase'=>$cost,'profit'=>(int)round($b['room_count']*$b['occupancy']*(1-$drop)*($b['average_rent']-$b['variable_cost_per_occupied']*(1+$cost))-$b['fixed_cost']*(1+$cost))]; return $out; }
    private function random(int $seed,int $index):float { return hexdec(substr(hash('sha256',"{$seed}:{$index}"),0,8))/0xffffffff; }
    private function triangular(array $range,int $seed,int $index):float { [$min,$mode,$max]=$range; if($max<=$min)return (float)$min; $u=$this->random($seed,$index); $split=($mode-$min)/($max-$min); return $u<$split?$min+sqrt($u*($max-$min)*($mode-$min)):$max-sqrt((1-$u)*($max-$min)*($max-$mode)); }
    private function percentiles(array $v):array { return ['p10'=>$this->quantile($v,.1),'p50'=>$this->quantile($v,.5),'p90'=>$this->quantile($v,.9)]; }
    private function quantile(array $v,float $q):?int { return $v ? (int)$v[(int)floor((count($v)-1)*$q)] : null; }
}
