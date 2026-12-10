<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('booking', function (Blueprint $table) {
            $table->unsignedTinyInteger('reschedule_count')->default(0)->after('batas_bayar');
            $table->dateTime('rescheduled_at')->nullable()->after('reschedule_count');
            $table->text('jadwal_sebelumnya')->nullable()->after('rescheduled_at');
        });
    }

    public function down(): void
    {
        Schema::table('booking', function (Blueprint $table) {
            $table->dropColumn(['reschedule_count', 'rescheduled_at', 'jadwal_sebelumnya']);
        });
    }
};
