<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('tenant_contracts', function (Blueprint $table) {
            $table->dropForeign(['tenant_id']);
            $table->foreignId('tenant_id')->nullable()->change();
            $table->string('tenant_code', 32)->nullable()->after('tenant_id');
            $table->string('imported_code', 32)->nullable()->unique()->after('tenant_code');
            $table->foreign('tenant_id')->references('id')->on('tenants')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('tenant_contracts', function (Blueprint $table) {
            $table->dropForeign(['tenant_id']);
            $table->dropUnique(['imported_code']);
            $table->dropColumn(['tenant_code', 'imported_code']);
            $table->foreignId('tenant_id')->nullable(false)->change();
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
        });
    }
};
