<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('refund', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')
                ->unique()
                ->constrained('booking')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->foreignId('member_id')
                ->constrained('users')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->foreignId('admin_id')
                ->nullable()
                ->constrained('users')
                ->cascadeOnUpdate()
                ->nullOnDelete();
            $table->decimal('nominal_refund', 12, 2);
            $table->string('bank_tujuan', 80);
            $table->string('nomor_rekening', 60);
            $table->string('atas_nama', 100);
            $table->text('alasan');
            $table->enum('status_refund', ['menunggu', 'disetujui', 'ditolak'])->default('menunggu');
            $table->string('bukti_refund')->nullable();
            $table->text('catatan_admin')->nullable();
            $table->dateTime('processed_at')->nullable();
            $table->timestamps();

            $table->index(['status_refund', 'created_at']);
            $table->index('member_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('refund');
    }
};
