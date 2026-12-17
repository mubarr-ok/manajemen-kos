<?php

namespace Tests\Unit;

use App\Services\Simulasi\ScenarioXlsxExport;
use App\Services\Simulasi\XlsxReader;
use Tests\TestCase;

class ScenarioXlsxExportTest extends TestCase
{
    public function test_exported_xlsx_can_be_reopened(): void
    {
        $path=tempnam(sys_get_temp_dir(),'scenario-xlsx-');
        try {
            (new ScenarioXlsxExport())->write([['Skenario','Uji anonim'],['Hasil','Rp 1.000']],$path);
            $sheets=(new XlsxReader())->read($path);
            self::assertSame('Skenario',$sheets['Skenario'][1][0]);
            self::assertSame('Uji anonim',$sheets['Skenario'][1][1]);
        } finally { @unlink($path); }
    }
}
