<?php

namespace App\Console\Commands;

use App\Services\Simulasi\ImportDataset;
use Illuminate\Console\Command;
use Throwable;

class ImportSimulationDataset extends Command
{
    protected $signature = 'simulasi:import {path} {--fresh} {--source=riil}';
    protected $description = 'Impor dataset simulasi kos dari workbook XLSX';

    public function handle(ImportDataset $importer): int
    {
        try {
            $result = $importer->import($this->argument('path'), (bool) $this->option('fresh'), $this->option('source'));
            $this->info($result['unchanged'] ? 'Dataset sama; tidak ada perubahan.' : 'Dataset simulasi berhasil diimpor.');
            $this->line('Jumlah baris: '.$result['row_count']);
            foreach ($result['warnings'] as $warning) $this->warn($warning);
            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }
    }
}
