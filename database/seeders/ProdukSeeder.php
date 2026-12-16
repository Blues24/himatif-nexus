<?php

namespace Database\Seeders;

use App\Models\Produk;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class ProdukSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $items = [
            [
                'nama_produk' => 'Kaos Orange',
                'deskripsi_produk' => 'bahan lembut',
                'harga_produk' => 45000.00,
                'stok_produk' => 100,
                'image_file' => 'kaos-orange.jpg',
            ],
            [
                'nama_produk' => 'Ganci LKMM-M',
                'deskripsi_produk' => 'Ini adalah ganci',
                'harga_produk' => 10000.00,
                'stok_produk' => 50,
                'image_file' => 'ganci-lkmm-m.jpg',
            ],
            [
                'nama_produk' => 'Syal Himatif',
                'deskripsi_produk' => 'Syal Official Himatif',
                'harga_produk' => 10000.00,
                'stok_produk' => 120,
                'image_file' => 'syal-himatif.png',
            ],
        ];

        foreach ($items as $item) {
            $imageFile = $item['image_file'];
            unset($item['image_file']);

            $sourcePath = public_path("images/produk/{$imageFile}");
            $storagePath = "produk/{$imageFile}";

            if (File::exists($sourcePath)) {
                Storage::disk('public')->put($storagePath, File::get($sourcePath));
                $item['gambar_produk'] = $storagePath;
            }

            Produk::query()->updateOrCreate(
                ['nama_produk' => $item['nama_produk']],
                $item
            );
        }
    }
}
