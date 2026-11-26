<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lapangan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kategori_id')
                ->constrained('kategori_olahraga')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->string('nama_lapangan', 120);
            $table->string('slug', 140)->unique();
            $table->string('lokasi', 120);
            $table->string('permukaan', 80)->nullable();
            $table->string('ukuran', 40)->nullable();
            $table->string('kapasitas', 40)->nullable();
            $table->json('fasilitas')->nullable();
            $table->text('deskripsi')->nullable();
            $table->decimal('harga_siang', 12, 2);
            $table->decimal('harga_malam', 12, 2);
            $table->string('gambar')->nullable();
            $table->boolean('status_aktif')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lapangan');
    }
};
