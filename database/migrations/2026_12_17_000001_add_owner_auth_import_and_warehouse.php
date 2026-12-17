<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('import_batches', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('filename');
            $table->string('status', 20)->default('review');
            $table->unsignedInteger('valid_rows')->default(0);
            $table->unsignedInteger('skipped_rows')->default(0);
            $table->timestamps();
        });

        Schema::create('import_rows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('import_batch_id')->constrained('import_batches')->cascadeOnDelete();
            $table->unsignedInteger('row_number');
            $table->json('raw_data');
            $table->string('status', 20);
            $table->string('reason')->nullable();
            $table->timestamps();
            $table->unique(['import_batch_id', 'row_number']);
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('import_batch_id')->nullable()->constrained('import_batches')->nullOnDelete();
            $table->string('source', 20)->default('nyata');
            $table->string('tenant_name')->nullable();
            $table->string('room_name')->nullable();
        });

        DB::table('payments')
            ->join('tenants', 'payments.tenant_id', '=', 'tenants.id')
            ->leftJoin('rooms', 'tenants.room_id', '=', 'rooms.id')
            ->select('payments.id as payment_row_id', 'tenants.name as snapshot_tenant', 'rooms.name as snapshot_room', 'tenants.room_name as historic_room')
            ->orderBy('payments.id')
            ->chunkById(500, function ($payments) {
                foreach ($payments as $payment) {
                    DB::table('payments')->where('id', $payment->payment_row_id)->update([
                        'tenant_name' => $payment->snapshot_tenant,
                        'room_name' => $payment->snapshot_room ?: $payment->historic_room,
                    ]);
                }
            }, 'payments.id', 'payment_row_id');

        Schema::create('dw_dim_waktu', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal')->unique();
            $table->unsignedTinyInteger('bulan');
            $table->unsignedTinyInteger('kuartal');
            $table->unsignedSmallInteger('tahun');
        });

        Schema::create('dw_dim_kamar', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->nullable()->constrained()->nullOnDelete();
            $table->string('nomor_kamar');
            $table->unsignedBigInteger('tarif_bulanan');
            $table->unique(['room_id', 'nomor_kamar']);
        });

        Schema::create('dw_dim_penghuni', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('kode_anonim')->unique();
            $table->date('tanggal_mulai');
            $table->boolean('aktif');
        });

        Schema::create('dw_fact_pembayaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('tanggal_id')->constrained('dw_dim_waktu')->cascadeOnDelete();
            $table->foreignId('kamar_id')->nullable()->constrained('dw_dim_kamar')->nullOnDelete();
            $table->foreignId('penghuni_id')->constrained('dw_dim_penghuni')->cascadeOnDelete();
            $table->unsignedBigInteger('nominal');
            $table->string('periode', 7);
            $table->integer('selisih_hari_jatuh_tempo')->nullable();
            $table->string('sumber', 20);
        });

        Schema::create('dw_fact_hunian', function (Blueprint $table) {
            $table->id();
            $table->string('periode', 7);
            $table->foreignId('kamar_id')->constrained('dw_dim_kamar')->cascadeOnDelete();
            $table->boolean('terisi');
            $table->unsignedBigInteger('tarif_bulanan');
            $table->unique(['periode', 'kamar_id']);
        });

        Schema::create('dw_refresh_runs', function (Blueprint $table) {
            $table->id();
            $table->timestamp('started_at');
            $table->unsignedInteger('duration_ms')->nullable();
            $table->unsignedInteger('payment_rows')->default(0);
            $table->unsignedInteger('occupancy_rows')->default(0);
            $table->string('status', 20);
            $table->text('message')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dw_refresh_runs');
        Schema::dropIfExists('dw_fact_hunian');
        Schema::dropIfExists('dw_fact_pembayaran');
        Schema::dropIfExists('dw_dim_penghuni');
        Schema::dropIfExists('dw_dim_kamar');
        Schema::dropIfExists('dw_dim_waktu');
        Schema::table('payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('import_batch_id');
            $table->dropColumn(['source', 'tenant_name', 'room_name']);
        });
        Schema::dropIfExists('import_rows');
        Schema::dropIfExists('import_batches');
        Schema::dropIfExists('users');
    }
};
