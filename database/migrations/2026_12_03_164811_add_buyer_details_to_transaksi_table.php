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
        Schema::table('transaksi', function (Blueprint $table) {
            $table->string('nama_pemesan', 100)->nullable()->after('user_id');
            $table->string('nim_kelas', 50)->nullable()->after('nama_pemesan');
            $table->string('no_whatsapp', 25)->nullable()->after('nim_kelas');
            $table->text('catatan')->nullable()->after('no_whatsapp');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transaksi', function (Blueprint $table) {
            $table->dropColumn(['nama_pemesan', 'nim_kelas', 'no_whatsapp', 'catatan']);
        });
    }
};
