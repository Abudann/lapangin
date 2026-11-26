<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking', function (Blueprint $table) {
            $table->id();
            $table->string('kode_booking', 30)->unique();
            $table->foreignId('member_id')
                ->constrained('users')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->foreignId('promo_id')
                ->nullable()
                ->constrained('promo')
                ->cascadeOnUpdate()
                ->nullOnDelete();
            $table->date('tanggal_booking');
            $table->decimal('total_biaya', 12, 2);
            $table->decimal('potongan_diskon', 12, 2)->default(0);
            $table->decimal('total_bayar', 12, 2);
            $table->enum('status_booking', [
                'menunggu_bayar',
                'menunggu_verifikasi',
                'terkonfirmasi',
                'selesai',
                'ditolak',
                'dibatalkan',
                'kedaluwarsa',
            ])->default('menunggu_bayar');
            $table->dateTime('batas_bayar');
            $table->timestamps();

            $table->index(['member_id', 'status_booking']);
            $table->index(['status_booking', 'batas_bayar']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking');
    }
};
