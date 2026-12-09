<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        $duplicate = DB::table('payments')
            ->select('tenant_id', 'period')
            ->selectRaw('COUNT(*) as payment_count')
            ->groupBy('tenant_id', 'period')
            ->havingRaw('COUNT(*) > 1')
            ->first();

        if ($duplicate) {
            throw new RuntimeException('Ada pembayaran ganda untuk penghuni dan periode yang sama. Tinjau catatan tersebut sebelum menjalankan migrasi ini.');
        }

        Schema::table('payments', function (Blueprint $table) {
            $table->unique(['tenant_id', 'period']);
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropUnique(['tenant_id', 'period']);
        });
    }
};
