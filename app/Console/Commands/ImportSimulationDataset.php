<?php

namespace App\Console\Commands;

use App\Services\Simulasi\ImportDataset;
use Illuminate\Console\Command;
use Throwable;

class ImportSimulationDataset extends Command
{
    protected $signature = 'simulasi:import {path} {--fresh} {--source=whatif} {--dry-run}';
    protected $description = 'Simpan snapshot asumsi dan pembanding simulasi tanpa menimpa data operasional KosKita';

    public function handle(ImportDataset $importer): int
    {
        try {
            $result = $importer->import($this->argument('path'), (bool) $this->option('fresh'), $this->option('source'), (bool) $this->option('dry-run'));
            if ($this->option('dry-run')) {
                $this->info('Validasi workbook berhasil; database tidak diubah.');
                $this->line('Jumlah baris yang akan disimpan: '.$result['row_count']);
                foreach ($result['warnings'] as $warning) $this->warn($warning);
                return self::SUCCESS;
            }
            $this->info($result['unchanged'] ? 'Snapshot ini sudah tercatat; database tidak diubah.' : 'Snapshot simulasi berhasil disimpan tanpa mengubah kamar, penghuni, kontrak, atau pembayaran operasional.');
            $this->line('Jumlah baris: '.$result['row_count']);
            foreach ($result['warnings'] as $warning) $this->warn($warning);
            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }
    }
}
