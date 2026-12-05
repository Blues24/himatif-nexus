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
        Schema::table('penyewaan_alats', function (Blueprint $table) {
            $table->uuid('user_id')->nullable()->change();
            $table->string('nama_peminjam', 100)->nullable()->after('user_id');
            $table->string('nim_organisasi', 100)->nullable()->after('nama_peminjam');
            $table->string('no_whatsapp', 25)->nullable()->after('nim_organisasi');
            $table->text('keperluan')->nullable()->after('no_whatsapp');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('penyewaan_alats', function (Blueprint $table) {
            $table->dropColumn(['nama_peminjam', 'nim_organisasi', 'no_whatsapp', 'keperluan']);
            $table->uuid('user_id')->nullable(false)->change();
        });
    }
};
