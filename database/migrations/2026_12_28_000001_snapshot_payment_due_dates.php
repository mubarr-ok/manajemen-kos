<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->date('due_date')->nullable();
        });

        // Older payments have no history of changes to the tenant's due day.
        DB::table('payments')
            ->join('tenants', 'tenants.id', '=', 'payments.tenant_id')
            ->select('payments.id', 'payments.period', 'tenants.due_day')
            ->whereNull('payments.due_date')
            ->where('tenants.due_day', '>', 0)
            ->eachById(function ($payment) {
                DB::table('payments')->where('id', $payment->id)->whereNull('due_date')->update([
                    'due_date' => sprintf('%s-%02d', $payment->period, min(28, $payment->due_day)),
                ]);
            }, 500, 'payments.id', 'id');
    }

    public function down(): void
    {
        Schema::table('payments', fn (Blueprint $table) => $table->dropColumn('due_date'));
    }
};
