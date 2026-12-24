<?php

namespace App\Services\Simulasi;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ImportDataset
{
    private const REQUIRED = [
        'Kamar' => ['id_kamar','lantai','tipe','kamar_mandi','ukuran_m2','faktor_tarif','tarif_normal_per_bulan','tarif_sebelum_kenaikan','status'],
        'Kontrak_Penghuni' => ['id_kontrak','id_kamar','tipe_kamar','id_penghuni','tgl_mulai','tgl_selesai','durasi_bln','tarif_per_bulan','keputusan','jenis_kontrak','nilai_kontrak'],
        'Biaya_Tetap' => ['Bulan','Gaji penjaga','Wi-Fi','Sampah & keamanan','Listrik area umum','Cadangan PBB & perawatan','Total biaya tetap','Catatan'],
        'Biaya_Variabel' => ['Bulan','Terisi AC','Terisi Non-AC','Listrik / kamar AC','Listrik / kamar Non-AC','Air / kamar','Laundry sprei / kamar','Kebersihan / kamar','Total biaya variabel','Rata-rata per kamar terisi'],
        'Kompetitor_3km' => ['id_listing','nama_kos','kecamatan','tipe_penghuni','harga_bulanan','ada_ac','km_dalam','wifi','ukuran_m2','kamar_tersedia','rating','jumlah_review','lat','lon','url','jarak_km'],
    ];

    public function import(string $path, bool $fresh = false, string $source = 'riil', bool $dryRun = false): array
    {
        if (!is_file($path)) throw new RuntimeException('Berkas sumber tidak ditemukan.');
        if (!in_array($source, ['riil','sintetis','whatif'], true)) throw new RuntimeException('Sumber harus riil, sintetis, atau whatif.');
        $sheets = app(XlsxReader::class)->read($path);
        $errors = [];
        foreach (array_merge(array_keys(self::REQUIRED), ['Param_Skenario','Asumsi']) as $name) {
            if (!array_key_exists($name, $sheets)) $errors[] = "Sheet {$name}: tidak ditemukan.";
        }
        if ($errors) throw new RuntimeException(implode("\n", $errors));

        $records = [];
        foreach (self::REQUIRED as $sheet => $required) {
            $rows = $sheets[$sheet];
            $headerLine = array_key_first($rows);
            $headers = array_map(fn ($v) => trim((string) $v)==='jarak_km (ke UPN Jatim)'?'jarak_km':trim((string)$v), $rows[$headerLine] ?? []);
            $map = array_flip($headers);
            foreach ($required as $column) if (!array_key_exists($column, $map)) $errors[] = "Sheet {$sheet} baris {$headerLine}: kolom wajib '{$column}' tidak ditemukan.";
            if ($errors) continue;
            foreach ($rows as $line => $values) {
                if ($line === $headerLine || !array_filter($values, fn ($v) => trim((string) $v) !== '')) continue;
                if ($sheet === 'Kamar' && !array_filter($required, fn ($column) => $column !== 'id_kamar' && trim((string) ($values[$map[$column]] ?? '')) !== '')) continue;
                $item = [];
                foreach ($headers as $idx => $header) {
                    if (str_ends_with(strtolower($header), '(bantu)') || $header === '') continue;
                    $value = $values[$idx] ?? '';
                    if (in_array($header, ['tgl_mulai','tgl_selesai','Bulan'], true) && is_numeric($value) && (float) $value > 0) {
                        $value = CarbonImmutable::create(1899, 12, 30, 0, 0, 0, 'Asia/Jakarta')->addDays((int) $value)->format('Y-m-d');
                    }
                    if ($this->isMoneyColumn($sheet, $header) && is_numeric($value)) $value = (int) round((float) $value);
                    $item[$header] = $value;
                }
                $records[$sheet][] = ['row_number' => $line, 'data' => $item];
                $this->validateRow($sheet, $line, $item, $errors);
            }
        }

        $roomIds = array_column(array_map(fn ($r) => $r['data'], $records['Kamar'] ?? []), 'id_kamar');
        if (count($roomIds) !== count(array_unique($roomIds))) $errors[] = 'Sheet Kamar: id_kamar duplikat ditemukan.';
        $contracts = $records['Kontrak_Penghuni'] ?? [];
        $contractIds = array_column(array_map(fn ($r) => $r['data'], $contracts), 'id_kontrak');
        if (count($contractIds) !== count(array_unique($contractIds))) $errors[] = 'Sheet Kontrak_Penghuni: id_kontrak duplikat ditemukan.';
        $byRoom = [];
        foreach ($contracts as $record) {
            $d = $record['data']; $line = $record['row_number'];
            if (!in_array($d['id_kamar'] ?? '', $roomIds, true)) $errors[] = "Sheet Kontrak_Penghuni baris {$line}: id_kamar tidak ada di sheet Kamar.";
            if (!empty($d['tgl_mulai']) && !empty($d['tgl_selesai'])) $byRoom[$d['id_kamar']][] = [$d['tgl_mulai'], $d['tgl_selesai'], $line];
        }
        foreach ($byRoom as $entries) {
            usort($entries, fn ($a, $b) => strcmp($a[0], $b[0]));
            $latestEnd = null;
            foreach ($entries as $entry) {
                if ($latestEnd !== null && $entry[0] <= $latestEnd) $errors[] = "Sheet Kontrak_Penghuni baris {$entry[2]}: kontrak tumpang tindih pada kamar yang sama.";
                if ($latestEnd === null || $entry[1] > $latestEnd) $latestEnd = $entry[1];
            }
        }
        foreach(['Biaya_Tetap','Biaya_Variabel'] as $sheet){$seen=[];foreach($records[$sheet]??[] as $record){$month=substr((string)($record['data']['Bulan']??''),0,7);if(isset($seen[$month]))$errors[]="Sheet {$sheet} baris {$record['row_number']}: bulan {$month} tercatat lebih dari sekali.";$seen[$month]=true;}}
        $renovationSection=false;
        foreach ($sheets['Param_Skenario'] as $line => $row) {
            if (!array_filter($row, fn ($v) => trim((string) $v) !== '')) continue;
            if (str_starts_with((string)($row[0]??''),'B. Paket renovasi')) $renovationSection=true;
            foreach($row as $column=>$value) if(is_numeric($value)) {
                if((!$renovationSection&&in_array($column,[7,9],true))||($renovationSection&&$column>=1&&$column<=6))$row[$column]=(int)round((float)$value);
                else $row[$column]=(float)$value;
            }
            if($renovationSection && isset($row[0]) && !str_starts_with((string)$row[0],'B.') && !str_contains((string)$row[0],'Biaya min')) {
                foreach([[1,2,3,'biaya'],[4,5,6,'hari kamar kosong'],[7,8,9,'premi tarif']] as [$min,$mode,$max,$label])
                    if(isset($row[$min],$row[$mode],$row[$max]) && ((float)$row[$min]>(float)$row[$mode]||(float)$row[$mode]>(float)$row[$max]))$errors[]="Sheet Param_Skenario baris {$line}: rentang {$label} harus minimum ≤ modus ≤ maksimum.";
            }
            $records['Param_Skenario'][] = ['row_number'=>$line,'data'=>['cells'=>$row]];
        }
        foreach ($sheets['Asumsi'] as $line => $row) {
            if (!array_filter($row, fn ($v) => trim((string) $v) !== '')) continue;
            $label=mb_strtolower((string)($row[0]??''));
            if(isset($row[1])&&is_numeric($row[1])) {
                if(str_contains($label,'bulan awal'))$row[1]=CarbonImmutable::create(1899,12,30,0,0,0,'Asia/Jakarta')->addDays((int)$row[1])->format('Y-m-d');
                elseif(preg_match('/tarif|harga|biaya|gaji|pendapatan|pbb|perawatan/u',$label))$row[1]=(int)round((float)$row[1]);
                else $row[1]=(float)$row[1];
            }
            $records['Asumsi'][] = ['row_number'=>$line,'data'=>['cells'=>$row]];
        }
        $paramRows = $sheets['Param_Skenario'];
        foreach ([['A. Kenaikan tarif sewa','Δ renewal rate – rendah'],['B. Paket renovasi (per kamar)','Biaya min (Rp)']] as [$section,$column]) {
            $sectionLine = null;
            foreach ($paramRows as $line=>$row) if (str_starts_with((string)($row[0]??''),$section)) { $sectionLine=$line; break; }
            $sectionRow = $sectionLine === null ? null : ($paramRows[$sectionLine] ?? null);
            $next = $sectionLine === null ? null : ($paramRows[$sectionLine+1] ?? null);
            if ((!$sectionRow || !in_array($column,$sectionRow,true)) && (!$next || !in_array($column,$next,true))) $errors[] = "Sheet Param_Skenario baris ".($sectionLine ?? 1).": judul tabel atau kolom '{$column}' tidak ditemukan.";
        }
        $assumptionLabels = array_map(fn($row)=>mb_strtolower(trim((string)($row[0]??''))),$sheets['Asumsi']);
        if (!array_filter($assumptionLabels,fn($label)=>str_contains($label,'total kamar aktif'))) $errors[]='Sheet Asumsi: label total kamar aktif tidak ditemukan.';
        if ($errors) throw new RuntimeException(implode("\n", array_unique($errors)));

        $hash = hash_file('sha256', $path);
        $warnings = [];
        $months = count($records['Biaya_Tetap'] ?? []);
        if ($months < 12) $warnings[] = 'Riwayat kurang dari 12 bulan; parameter bawaan dipakai untuk estimasi perilaku.';
        if ($source === 'whatif') $warnings[] = 'Workbook berisi data operasional sintetis dan listing pasar. Data operasional KosKita tetap menjadi sumber utama; workbook hanya memberi asumsi dan pembanding.';
        if ($dryRun) return ['dataset_id'=>null,'row_count'=>array_sum(array_map('count',$records)),'unchanged'=>false,'warnings'=>$warnings,'sha256'=>$hash];
        $old = DB::table('sim_datasets')->where('source',$source)->where('sha256', $hash)->first();
        if ($old && !$fresh) return ['dataset_id' => $old->id, 'row_count' => $old->row_count, 'unchanged' => true, 'warnings' => json_decode($old->warnings ?: '[]', true)];
        $datasetId = DB::transaction(function () use ($hash, $path, $records, $fresh, $source, $warnings) {
            $existing = DB::table('sim_datasets')->where('source',$source)->first();
            if ($existing && !$fresh && $source !== 'whatif') throw new RuntimeException('Dataset simulasi sudah ada. Gunakan --fresh untuk menggantinya.');
            if ($existing && $fresh && $source !== 'whatif') DB::table('sim_datasets')->where('id', $existing->id)->delete();
            $id = DB::table('sim_datasets')->insertGetId([
                'source'=>$source, 'filename'=>basename($path), 'sha256'=>$hash,
                'row_count'=>array_sum(array_map('count', $records)), 'warnings'=>json_encode($warnings),
                'imported_at'=>now('Asia/Jakarta'), 'created_at'=>now(), 'updated_at'=>now(),
            ]);
            foreach ($records as $sheet => $rows) foreach ($rows as $row) DB::table('sim_records')->insert([
                'sim_dataset_id'=>$id, 'sheet'=>$sheet, 'row_number'=>$row['row_number'], 'data'=>json_encode($row['data'], JSON_UNESCAPED_UNICODE),
            ]);
            return $id;
        });
        return ['dataset_id'=>$datasetId, 'row_count'=>array_sum(array_map('count', $records)), 'unchanged'=>false, 'warnings'=>$warnings];
    }

    private function validateRow(string $sheet, int $line, array $data, array &$errors): void
    {
        $label = "Sheet {$sheet} baris {$line}: ";
        if ($sheet === 'Kamar') {
            if (empty($data['id_kamar'])) $errors[] = $label.'id_kamar wajib diisi.';
            if (!in_array($data['tipe'] ?? '', ['AC','Non-AC'], true)) $errors[] = $label.'tipe harus AC atau Non-AC.';
            if (!in_array($data['kamar_mandi'] ?? '', ['Dalam','Luar'], true)) $errors[] = $label.'kamar_mandi harus Dalam atau Luar.';
            foreach (['lantai','ukuran_m2','faktor_tarif','tarif_sebelum_kenaikan'] as $field) if (!is_numeric($data[$field] ?? null) || (float)$data[$field]<0) $errors[]=$label."{$field} harus berupa angka nol atau lebih.";
            if (!is_numeric($data['tarif_normal_per_bulan'] ?? null) || (int) $data['tarif_normal_per_bulan'] <= 0) $errors[] = $label.'tarif normal harus lebih dari Rp 0.';
            if (empty($data['status'])) $errors[]=$label.'status wajib diisi.';
        }
        if ($sheet === 'Kontrak_Penghuni') {
            foreach (['id_kontrak','id_kamar','id_penghuni','tipe_kamar','jenis_kontrak','keputusan'] as $field) if (empty($data[$field])) $errors[]=$label."{$field} wajib diisi.";
            if (!in_array($data['tipe_kamar'] ?? '', ['AC','Non-AC'], true)) $errors[]=$label.'tipe_kamar harus AC atau Non-AC.';
            if (!in_array($data['jenis_kontrak'] ?? '', ['Baru','Perpanjangan'], true)) $errors[]=$label.'jenis_kontrak tidak dikenali.';
            if (!in_array($data['keputusan'] ?? '', ['Diperpanjang','Tidak diperpanjang','Belum jatuh tempo','Belum diputuskan'], true)) $errors[]=$label.'keputusan tidak dikenali.';
            foreach (['tgl_mulai','tgl_selesai'] as $field) {
                try { if (!isset($data[$field]) || !CarbonImmutable::parse($data[$field])->isValid()) throw new \Exception(); }
                catch (\Throwable) { $errors[] = $label."{$field} bukan tanggal yang valid."; }
            }
            try {
                $start=CarbonImmutable::parse($data['tgl_mulai']); $end=CarbonImmutable::parse($data['tgl_selesai']);
                if ($start->day!==1 || !$end->isLastOfMonth()) $errors[]=$label.'kontrak harus dimulai pada tanggal 1 dan berakhir pada hari terakhir bulan.';
            } catch (\Throwable) {}
            if (!is_numeric($data['tarif_per_bulan'] ?? null) || (int) $data['tarif_per_bulan'] <= 0) $errors[] = $label.'tarif_per_bulan harus lebih dari Rp 0.';
            foreach (['durasi_bln','nilai_kontrak'] as $field) if (!is_numeric($data[$field] ?? null) || (float)$data[$field]<=0) $errors[]=$label."{$field} harus angka lebih dari nol.";
            if (!empty($data['tgl_mulai']) && !empty($data['tgl_selesai']) && $data['tgl_selesai'] < $data['tgl_mulai']) $errors[] = $label.'tgl_selesai harus sesudah tgl_mulai.';
        }
        if (in_array($sheet, ['Biaya_Tetap','Biaya_Variabel'], true)) {
            if (empty($data['Bulan'])) $errors[] = $label.'Bulan wajib diisi.';
            else try { CarbonImmutable::parse($data['Bulan']); } catch (\Throwable) { $errors[]=$label.'Bulan bukan tanggal valid.'; }
            foreach ($data as $field=>$value) if (!in_array($field,['Bulan','Catatan'],true) && (!is_numeric($value) || (float)$value<0)) $errors[]=$label."{$field} harus angka nol atau lebih.";
        }
        if($sheet==='Kompetitor_3km'){
            if(!is_numeric($data['harga_bulanan']??null)||(int)$data['harga_bulanan']<=0)$errors[]=$label.'harga_bulanan harus lebih dari Rp 0.';
            foreach(['ada_ac','km_dalam','wifi'] as $field)if(!in_array($data[$field]??'', ['Ya','Tidak',''],true))$errors[]=$label."{$field} harus Ya atau Tidak.";
            foreach(['lat','lon','jarak_km','ukuran_m2','kamar_tersedia','jumlah_review'] as $field)if(($data[$field]??'')!==''&&!is_numeric($data[$field]))$errors[]=$label."{$field} harus berupa angka.";
            if(isset($data['jarak_km'])&&is_numeric($data['jarak_km'])&&(float)$data['jarak_km']>3.0001)$errors[]=$label.'jarak_km harus berada dalam radius 3 km.';
            if(!empty($data['url'])&&!filter_var($data['url'],FILTER_VALIDATE_URL))$errors[]=$label.'url tidak valid.';
        }
    }

    private function isMoneyColumn(string $sheet,string $column):bool
    {
        return match($sheet){
            'Kamar'=>in_array($column,['tarif_normal_per_bulan','tarif_sebelum_kenaikan'],true),
            'Kontrak_Penghuni'=>in_array($column,['tarif_per_bulan','nilai_kontrak'],true),
            'Biaya_Tetap'=>!in_array($column,['Bulan','Catatan'],true),
            'Biaya_Variabel'=>!in_array($column,['Bulan','Terisi AC','Terisi Non-AC'],true),
            'Kompetitor_3km'=>$column==='harga_bulanan',
            default=>false,
        };
    }
}
