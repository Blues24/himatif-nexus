<?php

namespace Database\Seeders;

use App\Models\Kegiatan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class KegiatanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $items = [
            [
                'nama_kegiatan' => 'PKPS 2026',
                'deskripsi_kegiatan' => '<p style="text-align: justify;">Waktunya membuka lembaran baru dan memulai perjalanan bersama keluarga besar Himpunan Mahasiswa Teknik Informatika Politeknik Negeri Indramayu! Dengan semangat &ldquo;Memperkuat Budaya Kolaborasi, Mengakselerasi Potensi Diri, dan Menciptakan Karya Digital Berdaya Solusi&rdquo;, mari siapkan diri untuk mengikuti rangkaian PKPS Teknik Informatika 2026. Pelaksanaan: 12&ndash;13 Agustus 2026 untuk Mahasiswa Program Studi Teknik Informatika. See you at PKPS 2026!</p>',
                'tanggal_pelaksanaan' => '2026-08-12',
                'waktu_pelaksanaan' => '07.00 - Selesai',
                'lokasi_kegiatan' => 'Kampus Polindra',
                'target_sasaran' => 'Mahasiswa Teknik Informatika Tingkat 1',
                'tautan_pendaftaran' => null,
                'judul_dokumentasi' => null,
                'deskripsi_dokumentasi' => null,
                'tautan_dokumentasi' => null,
                'status_kegiatan' => 'selesai',
                'image_file' => 'pkps-2026.jpg',
            ],
            [
                'nama_kegiatan' => 'Manajerial Sumber Daya Mahasiswa (MSDM) HIMATIF',
                'deskripsi_kegiatan' => '<p style="text-align: justify;">Kegiatan Manajerial Sumber Daya Mahasiswa (MSDM) menjadi salah satu langkah untuk membekali pengurus HIMATIF dalam memahami alur kepengurusan, mekanisme administrasi, dan hal yang berkaitan dengan jalannya organisasi.</p><p style="text-align: justify;">Mengusung tema <i>&quot;Penguatan Tata Kelola Organisasi dan Tertib Administrasi dalam Mewujudkan Pengurus HIMATIF yang Sinergis dan Profesional&quot;</i>, kegiatan ini difokuskan pada:</p><ul><li><p style="text-align: justify;">Pemahaman alur kerja dan koordinasi kepengurusan HIMATIF</p></li><li><p style="text-align: justify;">Penerapan tertib administrasi dan pengelolaan dokumen organisasi</p></li><li><p style="text-align: justify;">Penguatan sinergi serta profesionalisme antar pengurus dalam menjalankan roda organisasi</p></li></ul>',
                'tanggal_pelaksanaan' => '2026-08-26',
                'waktu_pelaksanaan' => '08:00 - Selesai',
                'lokasi_kegiatan' => 'Kampus Polindra',
                'target_sasaran' => 'Mahasiswa Tingkat 1',
                'tautan_pendaftaran' => null,
                'judul_dokumentasi' => null,
                'deskripsi_dokumentasi' => null,
                'tautan_dokumentasi' => null,
                'status_kegiatan' => 'selesai',
                'image_file' => 'msdm-himatif.jpg',
            ],
            [
                'nama_kegiatan' => 'LKMMD 2026',
                'deskripsi_kegiatan' => '<p style="text-align: justify;">Hari kedua <b>Latihan Keterampilan Manajemen Mahasiswa Tingkat Dasar (LKMM-D) 2026</b> oleh HIMATIF Politeknik Negeri Indramayu merupakan kelanjutan sekaligus puncak rangkaian pembekalan kepemimpinan bagi mahasiswa baru/calon pengurus. Setelah mendalami materi dasar manajemen pada hari pertama, fokus Day 2 diarahkan pada implementasi praktis, kerja sama tim, serta evaluasi dinamika kelompok.</p><p style="text-align: justify;">Rangkaian kegiatan pada Day 2 meliputi:</p><ul><li><p style="text-align: justify;"><b>Simulasi &amp; Team Building (Focus Group Discussion):</b> Diskusi kelompok terbuka dan dinamika kelompok di area luar ruangan (<i>outdoor</i>) untuk menguji kemampuan koordinasi, pemecahan masalah (<i>problem-solving</i>), dan komunikasi antarpeserta.</p></li><li><p style="text-align: justify;"><b>Presentasi &amp; Evaluasi Gagasan:</b> Setiap kelompok mempresentasikan hasil diskusi atau simulasi studi kasus manajerial di hadapan panitia dan pemateri.</p></li><li><p style="text-align: justify;"><b>Sesi Apresiasi &amp; Pemberian Cinderamata:</b> Pemberian penghargaan bagi kelompok dan peserta teraktif, serta penyerahan kenang-kenangan sebagai bentuk apresiasi atas partisipasi dan dedikasi selama kegiatan.</p></li><li><p style="text-align: justify;"><b>Closing &amp; Komitmen Bersama:</b> Penyampaian pesan penutup dari panitia dan perwakilan pengurus HIMATIF, diakhiri dengan evaluasi bersama dan sesi dokumentasi.</p></li></ul><p style="text-align: justify;">Melalui rangkaian hari kedua ini, peserta diharapkan mampu mengaplikasikan keterampilan manajerial dasar, mempererat solidaritas, serta memiliki kesiapan mental dan organisasional yang lebih matang dalam berkontribusi di lingkungan kampus.</p>',
                'tanggal_pelaksanaan' => '2026-10-24',
                'waktu_pelaksanaan' => '07:00 - 17:00',
                'lokasi_kegiatan' => 'Kampus Polindra',
                'target_sasaran' => 'Mahasiswa TI Tingkat 1',
                'tautan_pendaftaran' => null,
                'judul_dokumentasi' => null,
                'deskripsi_dokumentasi' => null,
                'tautan_dokumentasi' => null,
                'status_kegiatan' => 'selesai',
                'image_file' => 'lkmmd-2026.jpg',
            ],
            [
                'nama_kegiatan' => 'Seminar Teknologi & Workshop',
                'deskripsi_kegiatan' => '<p style="text-align: justify;"><b>Seminar Teknologi dan Workshop 2026</b> merupakan agenda edukasi dan pengembangan kapasitas digital yang diselenggarakan oleh HIMATIF Politeknik Negeri Indramayu. Mengusung tema <i>&quot;Thriving in the AI Era &ndash; Building Competencies for a Digital Future&quot;</i>, kegiatan ini menghadirkan pemateri <b>Ihsan Doni Irawan, S.T., M.Kom</b> dan <b>Sahid Triambudhi, S.T., M.M.S.I.</b>, serta dipandu oleh MC <b>Faradiva Aulia</b> dan <b>Nia Fajarini</b>.</p><p style="text-align: justify;">Kegiatan ini dirancang untuk membantu peserta memahami perkembangan teknologi terkini, khususnya kecerdasan buatan (AI), sekaligus membekali keterampilan praktis yang relevan untuk menyiapkan karier dan kompetensi di masa depan digital.</p><p style="text-align: justify;">Detail pelaksanaan kegiatan:</p><ul><li><p style="text-align: justify;"><b>Hari/Tanggal:</b> Sabtu, 14 November 2026</p></li><li><p style="text-align: justify;"><b>Waktu:</b> 08:00 &ndash; 12:45 WIB</p></li><li><p style="text-align: justify;"><b>Tempat:</b> Auditorium Gedung Student Center Lantai 7, Politeknik Negeri Indramayu</p></li><li><p style="text-align: justify;"><b>Benefit peserta:</b> E-sertifikat, snack box, relasi &amp; knowledge, serta doorprize</p></li></ul>',
                'tanggal_pelaksanaan' => '2026-11-14',
                'waktu_pelaksanaan' => '08:00 - 12:45',
                'lokasi_kegiatan' => 'Auditorium POLINDRA',
                'target_sasaran' => 'Mahasiswa Aktif Polindra dan Siswa siswi SMA SMK Sederajat',
                'tautan_pendaftaran' => null,
                'judul_dokumentasi' => null,
                'deskripsi_dokumentasi' => null,
                'tautan_dokumentasi' => null,
                'status_kegiatan' => 'selesai',
                'image_file' => 'seminar-teknologi-2026.jpg',
            ],
            [
                'nama_kegiatan' => 'Latihan Keterampilan Manajemen Mahasiswa Tingkat Menengah',
                'deskripsi_kegiatan' => '<p style="text-align: justify;"><b>Latihan Keterampilan Manajemen Mahasiswa Tingkat Menengah (LKMM-M) 2026</b> merupakan wadah pembekalan kepemimpinan dan manajemen organisasi bagi mahasiswa untuk memperkuat kapasitas manajerial dalam merancang serta mengelola program kerja secara terstruktur. Mengusung tema <i>&quot;Wawasan, Gagasan, dan Koordinasi Untuk Organisasi yang Terencana&quot;</i>, kegiatan yang digelar pada 19 Desember 2026 ini menekankan pentingnya perencanaan strategis, perumusan gagasan yang solutif, serta koordinasi tim yang solid.</p><p style="text-align: justify;">Melalui LKMM-M, peserta didorong untuk:</p><ul><li><p style="text-align: justify;">Memperluas wawasan manajemen organisasi, analisis masalah, dan pengambilan keputusan berbasis kebutuhan anggota maupun lingkungan sekitar</p></li><li><p style="text-align: justify;">Merumuskan gagasan serta rencana kerja yang sistematis, terukur, dan berkelanjutan</p></li><li><p style="text-align: justify;">Membangun pola koordinasi dan komunikasi lintas fungsi agar pengelolaan organisasi berjalan terencana dan efektif</p></li></ul><p style="text-align: justify;">Dengan bekal tersebut, peserta diharapkan mampu berperan lebih matang dalam menggerakkan roda organisasi mahasiswa serta mengelola agenda kegiatan secara terarah dan profesional.</p>',
                'tanggal_pelaksanaan' => '2026-12-19',
                'waktu_pelaksanaan' => '07:00 - 17:00',
                'lokasi_kegiatan' => 'GSC Lantai 2 POLINDRA',
                'target_sasaran' => 'Mahasiswa Teknik Informatika Tingkat 1',
                'tautan_pendaftaran' => null,
                'judul_dokumentasi' => null,
                'deskripsi_dokumentasi' => null,
                'tautan_dokumentasi' => null,
                'status_kegiatan' => 'rencana',
                'image_file' => 'lkmm-m-2026.jpg',
            ],
        ];

        foreach ($items as $item) {
            $imageFile = $item['image_file'];
            unset($item['image_file']);

            $sourcePath = public_path("images/kegiatan/{$imageFile}");
            $storagePath = "kegiatan/{$imageFile}";

            if (File::exists($sourcePath)) {
                Storage::disk('public')->put($storagePath, File::get($sourcePath));
                $item['gambar_kegiatan'] = $storagePath;
            }

            Kegiatan::query()->updateOrCreate(
                ['nama_kegiatan' => $item['nama_kegiatan']],
                $item
            );
        }
    }
}
