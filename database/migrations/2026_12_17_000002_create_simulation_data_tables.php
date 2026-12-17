<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('sim_datasets', function (Blueprint $table) {
            $table->id();
            $table->string('source', 20)->default('riil');
            $table->string('filename');
            $table->char('sha256', 64);
            $table->unsignedInteger('row_count')->default(0);
            $table->json('warnings')->nullable();
            $table->timestamp('imported_at');
            $table->timestamps();
            $table->unique(['source', 'sha256']);
        });
        Schema::create('sim_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_dataset_id')->constrained()->cascadeOnDelete();
            $table->string('sheet', 80);
            $table->unsignedInteger('row_number');
            $table->json('data');
            $table->unique(['sim_dataset_id', 'sheet', 'row_number']);
            $table->index(['sheet', 'row_number']);
        });
        Schema::create('sim_scenarios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sim_dataset_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 120);
            $table->string('type', 30);
            $table->json('parameters');
            $table->json('results');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sim_scenarios');
        Schema::dropIfExists('sim_records');
        Schema::dropIfExists('sim_datasets');
    }
};
