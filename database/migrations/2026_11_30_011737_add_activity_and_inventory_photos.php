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
        if (! Schema::hasColumn('kegiatan', 'gambar_kegiatan') || ! Schema::hasColumn('kegiatan', 'updated_at')) {
            Schema::table('kegiatan', function (Blueprint $table) {
                if (! Schema::hasColumn('kegiatan', 'gambar_kegiatan')) {
                    $table->string('gambar_kegiatan')->nullable();
                }

                if (! Schema::hasColumn('kegiatan', 'updated_at')) {
                    $table->timestamp('updated_at')->nullable();
                }
            });
        }

        if (! Schema::hasColumn('inventaris_alat', 'gambar_barang')) {
            Schema::table('inventaris_alat', function (Blueprint $table) {
                $table->string('gambar_barang')->nullable();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('kegiatan', 'gambar_kegiatan')) {
            Schema::table('kegiatan', function (Blueprint $table) {
                $table->dropColumn('gambar_kegiatan');
            });
        }

        if (Schema::hasColumn('inventaris_alat', 'gambar_barang')) {
            Schema::table('inventaris_alat', function (Blueprint $table) {
                $table->dropColumn('gambar_barang');
            });
        }
    }
};
