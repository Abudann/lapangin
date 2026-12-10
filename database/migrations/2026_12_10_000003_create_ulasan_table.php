<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ulasan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')
                ->unique()
                ->constrained('booking')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->foreignId('lapangan_id')
                ->constrained('lapangan')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->foreignId('member_id')
                ->constrained('users')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->text('komentar')->nullable();
            $table->timestamps();

            $table->index(['lapangan_id', 'created_at']);
            $table->index('member_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ulasan');
    }
};
