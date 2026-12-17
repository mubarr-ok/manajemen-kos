<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->string('room_name')->nullable()->after('room_id');
        });

        $tenants = DB::table('tenants')
            ->join('rooms', 'tenants.room_id', '=', 'rooms.id')
            ->select('tenants.id', 'rooms.name')
            ->get();
        foreach ($tenants as $tenant) {
            DB::table('tenants')->where('id', $tenant->id)->update(['room_name' => $tenant->name]);
        }

        Schema::table('tenants', function (Blueprint $table) {
            $table->dropForeign(['room_id']);
            $table->foreignId('room_id')->nullable()->change();
            $table->foreign('room_id')->references('id')->on('rooms')->nullOnDelete();
        });
    }

    public function down(): void
    {
        if (DB::table('tenants')->whereNull('room_id')->exists()) {
            throw new RuntimeException('Cannot restore the required room relation while tenants reference deleted rooms.');
        }

        Schema::table('tenants', function (Blueprint $table) {
            $table->dropForeign(['room_id']);
            $table->foreignId('room_id')->nullable(false)->change();
            $table->foreign('room_id')->references('id')->on('rooms')->restrictOnDelete();
            $table->dropColumn('room_name');
        });
    }
};
