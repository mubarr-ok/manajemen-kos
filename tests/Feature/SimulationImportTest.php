<?php

namespace Tests\Feature;

use App\Services\Simulasi\ImportDataset;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SimulationImportTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('sim_datasets',function(Blueprint $table){$table->id();$table->string('source');$table->string('filename');$table->char('sha256',64);$table->unsignedInteger('row_count');$table->json('warnings')->nullable();$table->timestamp('imported_at');$table->timestamps();$table->unique(['source','sha256']);});
        Schema::create('sim_records',function(Blueprint $table){$table->id();$table->foreignId('sim_dataset_id')->constrained()->cascadeOnDelete();$table->string('sheet');$table->unsignedInteger('row_number');$table->json('data');$table->unique(['sim_dataset_id','sheet','row_number']);});
    }

    public function test_import_reads_named_sheets_and_is_idempotent(): void
    {
        $path=__DIR__.'/../Fixtures/simulasi-minimal.xlsx'; $importer=new ImportDataset();
        $first=$importer->import($path); $second=$importer->import($path);
        self::assertFalse($first['unchanged']); self::assertTrue($second['unchanged']);
        $synthetic=$importer->import($path,false,'sintetis'); self::assertNotSame($first['dataset_id'],$synthetic['dataset_id']);
        self::assertSame(2,\DB::table('sim_datasets')->count());
        self::assertSame(2,\DB::table('sim_records')->where('sheet','Kamar')->count());
        self::assertGreaterThan(0,$first['row_count']);
    }

    public function test_bad_workbook_is_rejected_before_any_dataset_is_written(): void
    {
        $path=tempnam(sys_get_temp_dir(),'simulasi-bad'); file_put_contents($path,'not an xlsx');
        try {$this->expectException(\RuntimeException::class); (new ImportDataset())->import($path);}
        finally { @unlink($path); }
        self::assertSame(0,\DB::table('sim_datasets')->count());
    }
}
