<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pembayaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')
                ->unique()
                ->constrained('booking')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->foreignId('metode_id')
                ->constrained('metode_pembayaran')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->foreignId('admin_id')
                ->nullable()
                ->constrained('users')
                ->cascadeOnUpdate()
                ->nullOnDelete();
            $table->enum('jenis_bayar', ['dp', 'lunas'])->default('lunas');
            $table->decimal('jumlah_bayar', 12, 2);
            $table->string('bukti_transfer');
            $table->dateTime('tanggal_bayar');
            $table->enum('status_verifikasi', ['menunggu', 'diterima', 'ditolak'])->default('menunggu');
            $table->text('catatan_admin')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayaran');
    }
};
