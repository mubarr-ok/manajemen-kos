<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void { Schema::table('tenants', fn (Blueprint $table) => $table->date('contract_ends_at')->nullable()); }
    public function down(): void { Schema::table('tenants', fn (Blueprint $table) => $table->dropColumn('contract_ends_at')); }
};
