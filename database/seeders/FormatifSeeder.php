<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\Formatif;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class FormatifSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $author = User::query()->where('email', 'infokom@himatif.test')->first()
            ?? User::query()->first();

        if ($author === null) {
            $this->call(UserSeeder::class);
            $author = User::query()->where('email', 'infokom@himatif.test')->first()
                ?? User::query()->first()
                ?? User::factory()->bph()->create();
        }

        $articles = [
            [
                'judul' => 'AI di Era Digital: Memperkuat Kompetensi, Bukan Sekadar Menggantikan',
                'slug' => 'ai-di-era-digital-memperkuat-kompetensi-bukan-sekadar-menggantikan',
                'kategori' => 'Formatif',
                'text_konten' => '<p style="text-align: justify;">Perkembangan kecerdasan buatan (artificial intelligence / AI) kini mengubah cara kita bekerja, belajar, dan membangun sistem. Mulai dari asisten kode, otomasi proses, hingga analisis data real-time, AI membantu mempercepat eksekusi tugas-tugas repetitif agar manusia bisa fokus pada perancangan solusi dan pengambilan keputusan yang lebih strategis.</p><p style="text-align: justify;">Namun, teknologi yang cepat tidak otomatis memberi nilai tambah tanpa kesiapan pengguna. Di era digital saat ini, kompetensi utama justru terletak pada kemampuan membaca masalah dengan tepat, memverifikasi hasil keluaran AI, serta menjaga keamanan dan etika penggunaan data. AI paling efektif ketika diposisikan sebagai co-pilot yang memperluas kapasitas kita, bukan pengganti nalar kritis.</p><p style="text-align: justify;">Ke depan, keunggulan kompetitif akan lahir dari perpaduan antara pemahaman fundamental yang kuat dan adaptasi yang terukur terhadap teknologi baru. Menguasai cara berkolaborasi dengan AI secara bertanggung jawab menjadi bekal penting untuk menghadapi perubahan industri yang terus bergerak.</p>',
                'status' => 'publish',
                'image_file' => 'ai-era-digital.jpg',
            ],
            [
                'judul' => 'GPU: Apa Itu dan Mengapa Penting untuk Komputasi Modern?',
                'slug' => 'gpu-apa-itu-dan-mengapa-penting-untuk-komputasi-modern',
                'kategori' => 'Formatif',
                'text_konten' => '<p style="text-align: justify;"><b>Graphics Processing Unit (GPU)</b> adalah unit pemrosesan khusus yang awalnya dirancang untuk mempercepat pengolahan grafis dan rendering visual pada komputer. Berbeda dengan CPU yang memproses tugas secara berurutan dengan inti berkinerja tinggi, GPU memiliki ribuan inti kecil yang bekerja secara paralel sehingga sangat unggul untuk beban kerja berulang dalam jumlah besar.</p><p style="text-align: justify;">Berkat kemampuan komputasi paralelnya, peran GPU kini berkembang jauh melampaui sekadar menampilkan gambar atau menjalankan game. Berikut beberapa penggunaan utama GPU:</p><ol><li><p style="text-align: justify;"><b>Grafis dan Multimedia:</b> Mempercepat rendering 3D, animasi, penyuntingan video beresolusi tinggi, serta tampilan antarmuka yang mulus.</p></li><li><p style="text-align: justify;"><b>Kecerdasan Buatan (AI) dan Machine Learning:</b> Melatih dan menjalankan model deep learning, pemrosesan bahasa alami, serta computer vision yang membutuhkan banyak operasi matriks secara bersamaan.</p></li><li><p style="text-align: justify;"><b>Komputasi Sains dan Simulasi:</b> Membantu simulasi fisika, pemodelan data besar, dan analisis numerik yang kompleks dengan waktu proses lebih singkat.</p></li></ol><p style="text-align: justify;">Secara umum, GPU terbagi menjadi <b>integrated GPU</b> (menyatu dengan prosesor utama, efisien daya untuk kebutuhan harian) dan <b>discrete/dedicated GPU</b> (kartu grafis terpisah dengan memori VRAM sendiri untuk performa tinggi).</p><p style="text-align: justify;">Memahami cara kerja GPU membantu kita memilih perangkat yang tepat—baik untuk kebutuhan desain, pengembangan aplikasi AI, maupun komputasi sehari-hari.</p>',
                'status' => 'publish',
                'image_file' => 'gpu-komputasi-modern.jpg',
            ],
            [
                'judul' => 'Domain & Hosting: Kenapa Website yang Sudah Jadi Belum Bisa Diakses Orang Lain?',
                'slug' => 'domain-hosting-kenapa-website-yang-sudah-jadi-belum-bisa-diakses-orang-lain',
                'kategori' => 'Formatif',
                'text_konten' => '<p style="text-align: justify;">Saat membuat website di komputer lokal—misalnya menggunakan Laragon, XAMPP, atau local server—website tersebut hanya bisa dibuka di perangkat yang sama. Agar website bisa diakses oleh siapa saja lewat internet sepanjang waktu, kita membutuhkan <b>Domain</b> dan <b>Hosting</b>.</p><p style="text-align: justify;">Secara sederhana, analoginya seperti ini:</p><ul><li><p style="text-align: justify;"><b>Hosting</b> ibarat <b>tanah atau bangunan toko</b> tempat menyimpan seluruh file website, database, gambar, dan kode aplikasi agar selalu aktif dan terhubung ke jaringan internet.</p></li><li><p style="text-align: justify;"><b>Domain</b> ibarat <b>alamat jalan</b> (seperti namadomain.com atau .id) yang memudahkan pengunjung menemukan lokasi website tersebut tanpa harus menghafal alamat IP server.</p></li></ul><p style="text-align: justify;">Lalu, mengapa website yang sudah selesai dibuat sering kali belum bisa diakses publik? Biasanya ada beberapa penyebab umum:</p><ol><li><p style="text-align: justify;"><b>Masih berjalan di localhost:</b> Proyek baru dijalankan di lingkungan lokal dan belum diunggah ke server hosting publik.</p></li><li><p style="text-align: justify;"><b>Belum mengarah ke server yang tepat:</b> Pengaturan DNS (seperti <i>A Record</i> atau <i>nameserver</i>) pada domain belum diarahkan ke alamat IP atau server hosting yang digunakan.</p></li><li><p style="text-align: justify;"><b>Proses propagasi DNS belum selesai:</b> Setelah pengaturan DNS diubah, pembaruan rute di internet membutuhkan waktu propagasi sebelum merata di semua jaringan.</p></li><li><p style="text-align: justify;"><b>Konfigurasi server atau web root belum sesuai:</b> File utama aplikasi belum ditempatkan pada direktori publik yang benar, layanan web server belum aktif, atau konfigurasi <i>reverse proxy</i>/SSL belum tepat.</p></li></ol><p style="text-align: justify;">Dengan memahami peran domain dan hosting, proses memublikasikan website dari tahap pengembangan lokal ke internet menjadi jauh lebih terarah dan mudah di-<i>troubleshooting</i>.</p>',
                'status' => 'publish',
                'image_file' => 'domain-hosting.jpg',
            ],
        ];

        foreach ($articles as $article) {
            $imageFile = $article['image_file'];
            unset($article['image_file']);

            $sourcePath = public_path("images/informasi/{$imageFile}");
            $storagePath = "formatif/{$imageFile}";

            if (File::exists($sourcePath)) {
                Storage::disk('public')->put($storagePath, File::get($sourcePath));
                $article['thumbnail_path'] = $storagePath;
            }

            $article['user_id'] = $author->user_uuid;

            Formatif::query()->updateOrCreate(
                ['slug' => $article['slug']],
                $article
            );
        }

        $bannerTitle = 'Open Registration: IT Competition 2026';
        $bannerSourcePath = public_path('images/banners/it-competition-2026.jpg');
        $bannerStoragePath = 'banners/it-competition-2026.jpg';
        $hasOtherActiveBanner = Banner::query()
            ->where('is_active', true)
            ->where('title', '!=', $bannerTitle)
            ->exists();

        if (File::exists($bannerSourcePath)) {
            Storage::disk('public')->put($bannerStoragePath, File::get($bannerSourcePath));
        }

        Banner::query()->updateOrCreate(
            ['title' => $bannerTitle],
            [
                'description' => 'Kompetisi nasional bertema "Empowering Innovation Through Technology" untuk pelajar SMA/SMK sederajat & mahasiswa. Batch 2 dibuka hingga 28 Desember 2026!',
                'image_path' => $bannerStoragePath,
                'button_label' => 'Daftar Sekarang',
                'button_url' => 'https://docs.google.com/forms/d/e/1FAIpQLSc_uIaiRzg4BpUXdRnnQZlDLfPtq-EVwsUkCm8rgmjfPdaUWg/viewform',
                'is_active' => ! $hasOtherActiveBanner,
            ]
        );
    }
}
