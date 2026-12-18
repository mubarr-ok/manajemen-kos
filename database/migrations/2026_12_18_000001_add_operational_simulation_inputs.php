<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('rooms', function (Blueprint $table) {
            $table->string('ac_type', 10)->nullable();
            $table->string('bathroom', 10)->nullable();
            $table->decimal('size_m2', 7, 2)->nullable();
            $table->unsignedSmallInteger('floor')->nullable();
        });

        Schema::table('tenants', function (Blueprint $table) {
            $table->unsignedBigInteger('monthly_rent')->nullable();
            $table->unsignedSmallInteger('contract_duration_months')->nullable();
            $table->string('renewal_decision', 24)->nullable();
        });

        Schema::create('sim_cost_profiles', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('version')->default(1);
            $table->json('fixed_costs');
            $table->json('variable_costs');
            $table->date('effective_at');
            $table->string('source', 20)->default('input_manual');
            $table->timestamps();
            $table->index(['effective_at', 'version']);
        });

        Schema::create('tenant_contracts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('room_id')->nullable()->constrained()->nullOnDelete();
            $table->date('started_at');
            $table->date('ends_at')->nullable();
            $table->unsignedSmallInteger('duration_months')->nullable();
            $table->unsignedBigInteger('monthly_rent');
            $table->string('decision', 24)->default('Belum diputuskan');
            $table->string('kind', 20)->default('Baru');
            $table->string('source', 20)->default('aplikasi');
            $table->timestamps();
            $table->index(['room_id', 'started_at', 'ends_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_contracts');
        Schema::dropIfExists('sim_cost_profiles');
        Schema::table('tenants', fn (Blueprint $table) => $table->dropColumn(['monthly_rent', 'contract_duration_months', 'renewal_decision']));
        Schema::table('rooms', fn (Blueprint $table) => $table->dropColumn(['ac_type', 'bathroom', 'size_m2', 'floor']));
    }
};
