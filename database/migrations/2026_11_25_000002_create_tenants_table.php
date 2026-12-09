<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained()->restrictOnDelete();
            $table->string('name', 120);
            $table->string('phone', 30);
            $table->string('email', 120)->nullable();
            $table->date('started_at');
            $table->date('moved_out_at')->nullable();
            $table->timestamps();
            $table->index(['room_id', 'moved_out_at']);
        });
    }

    public function down(): void { Schema::dropIfExists('tenants'); }
};
