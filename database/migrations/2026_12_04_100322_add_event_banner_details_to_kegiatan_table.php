<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('kegiatan', function (Blueprint $table) {
            $table->string('waktu_pelaksanaan', 100)->nullable();
            $table->string('lokasi_kegiatan')->nullable();
            $table->string('target_sasaran')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('kegiatan', function (Blueprint $table) {
            $table->dropColumn(['waktu_pelaksanaan', 'lokasi_kegiatan', 'target_sasaran']);
        });
    }
};
