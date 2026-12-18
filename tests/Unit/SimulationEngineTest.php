<?php

namespace Tests\Unit;

use App\Services\Simulasi\SimulationEngine;
use Tests\TestCase;

class SimulationEngineTest extends TestCase
{
    private function records(int $occupied=1): array
    {
        $rooms=[]; for($i=1;$i<=2;$i++)$rooms[]=['data'=>['id_kamar'=>'R'.$i,'status'=>'Aktif']];
        $contracts=[]; for($i=1;$i<=$occupied;$i++)$contracts[]=['data'=>['id_kamar'=>'R'.$i,'tgl_mulai'=>'2026-01-01','tgl_selesai'=>'2026-12-31','tarif_per_bulan'=>1000000,'keputusan'=>'Belum jatuh tempo','jenis_kontrak'=>'Baru']];
        return ['Kamar'=>$rooms,'Kontrak_Penghuni'=>$contracts,'Biaya_Tetap'=>[['data'=>['Bulan'=>'2026-01-01','Total biaya tetap'=>100000]]], 'Biaya_Variabel'=>[['data'=>['Bulan'=>'2026-01-01','Total biaya variabel'=>50000]]]];
    }

    public function test_baseline_and_stress_handle_zero_occupancy_and_break_even(): void
    {
        $engine=new SimulationEngine(); $base=$engine->baseline($this->records(0),3);
        self::assertEquals(0,$base['occupancy']);
        self::assertNull($base['break_even_occupancy']);
        $stress=$engine->stress($base,1,0,0);
        self::assertSame(0,$stress['revenue']); self::assertEquals(0,$stress['margin']);
    }

    public function test_baseline_supports_full_occupancy_and_stable_scenarios(): void
    {
        $engine=new SimulationEngine(); $base=$engine->baseline($this->records(2),3);
        self::assertEquals(1,$base['occupancy']);
        self::assertSame(0,$engine->stress($base,0,0,0)['delta']);
        $rent=$engine->rentIncrease($base,[],0,'semua','basis',42);
        self::assertSame($rent,$engine->rentIncrease($base,[],0,'semua','basis',42));
        $renovation=$engine->renovation($base,[],['package'=>'kosmetik'],42,.08);
        self::assertSame($renovation,$engine->renovation($base,[],['package'=>'kosmetik'],42,.08));
    }

    public function test_overlapping_room_contracts_are_counted_once_using_latest_start(): void
    {
        $records=$this->records(0);
        $records['Kontrak_Penghuni']=[
            ['data'=>['id_kamar'=>'R1','tgl_mulai'=>'2026-01-01','tgl_selesai'=>'2026-12-31','tarif_per_bulan'=>900000]],
            ['data'=>['id_kamar'=>'R1','tgl_mulai'=>'2026-01-15','tgl_selesai'=>'2026-12-31','tarif_per_bulan'=>1100000]],
        ];
        $base=(new SimulationEngine())->baseline($records,3);
        self::assertSame(1,$base['average_occupied']);
        self::assertSame(1100000,$base['average_rent']);
    }
}
