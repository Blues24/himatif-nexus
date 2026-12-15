<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('kegiatan_tautan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kegiatan_id')
                ->constrained('kegiatan', 'kegiatan_id')
                ->cascadeOnDelete();
            $table->string('jenis', 32);
            $table->string('label', 120);
            $table->text('url');
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();

            $table->index(['kegiatan_id', 'jenis', 'urutan']);
        });

        // Backfill existing kegiatan.tautan_pendaftaran values into kegiatan_tautan table
        // Using PDO query for database-agnostic compatibility
        $kegiatanRows = DB::table('kegiatan')
            ->select(['kegiatan_id', 'tautan_pendaftaran'])
            ->whereNotNull('tautan_pendaftaran')
            ->where('tautan_pendaftaran', '!=', '')
            ->get();

        foreach ($kegiatanRows as $row) {
            DB::table('kegiatan_tautan')->insert([
                'kegiatan_id' => $row->kegiatan_id,
                'jenis' => 'gform',
                'label' => 'Formulir Pendaftaran',
                'url' => $row->tautan_pendaftaran,
                'urutan' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kegiatan_tautan');
    }
};
