<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promo', function (Blueprint $table) {
            $table->id();
            $table->string('kode_promo', 40)->unique();
            $table->unsignedTinyInteger('persen_diskon');
            $table->decimal('min_transaksi', 12, 2)->default(0);
            $table->unsignedInteger('kuota')->default(0);
            $table->date('berlaku_sampai');
            $table->boolean('status_aktif')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promo');
    }
};
