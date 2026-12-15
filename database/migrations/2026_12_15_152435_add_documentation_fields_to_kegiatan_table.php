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
            $table->string('judul_dokumentasi')->nullable();
            $table->text('deskripsi_dokumentasi')->nullable();
            $table->text('tautan_dokumentasi')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('kegiatan', function (Blueprint $table) {
            $table->dropColumn([
                'judul_dokumentasi',
                'deskripsi_dokumentasi',
                'tautan_dokumentasi',
            ]);
        });
    }
};
