<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('sim_scenarios', function (Blueprint $table) {
            $table->foreignId('sim_cost_profile_id')->nullable()->constrained('sim_cost_profiles')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('sim_scenarios', function (Blueprint $table) {
            $table->dropConstrainedForeignId('sim_cost_profile_id');
            $table->dropConstrainedForeignId('user_id');
        });
    }
};
