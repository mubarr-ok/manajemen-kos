<?php

namespace App\Console\Commands;

use App\Services\WarehouseRefresh;
use Illuminate\Console\Command;

class RefreshWarehouse extends Command
{
    protected $signature = 'dw:refresh';

    protected $description = 'Perbarui data warehouse KosKita dari data operasional';

    public function handle(WarehouseRefresh $warehouse): int
    {
        $counts = $warehouse->refresh();
        $this->info("ETL selesai: {$counts['payments']} pembayaran, {$counts['occupancy']} snapshot hunian.");
        return self::SUCCESS;
    }
}
