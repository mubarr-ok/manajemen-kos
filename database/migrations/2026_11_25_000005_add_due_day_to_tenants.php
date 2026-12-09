<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void { Schema::table('tenants', fn (Blueprint $table) => $table->unsignedTinyInteger('due_day')->default(5)); }
    public function down(): void { Schema::table('tenants', fn (Blueprint $table) => $table->dropColumn('due_day')); }
};
