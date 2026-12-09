<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('amount');
            $table->string('period', 7);
            $table->date('paid_at');
            $table->string('note')->nullable();
            $table->timestamps();
            $table->index(['period', 'paid_at']);
        });
    }

    public function down(): void { Schema::dropIfExists('payments'); }
};
