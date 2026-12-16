<?php

namespace Database\Seeders;

use App\Models\Inventaris;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class InventarisSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $items = [
            [
                'nama_barang' => 'Handy Talky (HT)',
                'stok' => 10,
                'kondisi' => 'baik',
                'image_file' => 'handy-talky.jpg',
            ],
            [
                'nama_barang' => 'Proyektor Epson',
                'stok' => 1,
                'kondisi' => 'baik',
                'image_file' => 'proyektor-epson.webp',
            ],
            [
                'nama_barang' => 'Megaphone',
                'stok' => 1,
                'kondisi' => 'baik',
                'image_file' => 'megaphone.webp',
            ],
            [
                'nama_barang' => 'Baterai Kamera',
                'stok' => 2,
                'kondisi' => 'baik',
                'image_file' => 'baterai-kamera.jpg',
            ],
            [
                'nama_barang' => 'Kamera Canon',
                'stok' => 1,
                'kondisi' => 'baik',
                'image_file' => 'kamera-canon.jpg',
            ],
        ];

        foreach ($items as $item) {
            $imageFile = $item['image_file'];
            unset($item['image_file']);

            $sourcePath = public_path("images/inventaris/{$imageFile}");
            $storagePath = "inventaris/{$imageFile}";

            if (File::exists($sourcePath)) {
                Storage::disk('public')->put($storagePath, File::get($sourcePath));
                $item['gambar_barang'] = $storagePath;
            }

            Inventaris::query()->updateOrCreate(
                ['nama_barang' => $item['nama_barang']],
                $item
            );
        }
    }
}
