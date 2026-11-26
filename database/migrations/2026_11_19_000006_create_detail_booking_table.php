<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detail_booking', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')
                ->constrained('booking')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->foreignId('lapangan_id')
                ->constrained('lapangan')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->date('tanggal_main');
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->unsignedTinyInteger('durasi_jam');
            $table->decimal('subtotal', 12, 2);
            $table->timestamps();

            $table->index(['lapangan_id', 'tanggal_main', 'jam_mulai', 'jam_selesai'], 'idx_detail_slot_check');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_booking');
    }
};
