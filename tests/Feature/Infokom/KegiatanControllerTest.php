<?php

namespace Tests\Feature\Infokom;

use App\Models\Kegiatan;
use App\Models\User;
use Database\Seeders\KegiatanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KegiatanControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_renders_without_authentication(): void
    {
        $response = $this->get('/kegiatan');

        $response->assertOk();
    }

    public function test_index_keeps_upcoming_kegiatan_before_newly_created_completed_kegiatan(): void
    {
        $upcomingSoon = Kegiatan::factory()->create([
            'nama_kegiatan' => 'LKMM-M Akan Datang',
            'tanggal_pelaksanaan' => '2026-12-19',
            'status_kegiatan' => 'rencana',
            'created_at' => now()->subDays(3),
        ]);

        $completedOlderDateNewerRecord = Kegiatan::factory()->create([
            'nama_kegiatan' => 'LKMMD Oktober',
            'tanggal_pelaksanaan' => '2026-10-24',
            'status_kegiatan' => 'selesai',
            'created_at' => now(),
        ]);

        $completedNewerDateOlderRecord = Kegiatan::factory()->create([
            'nama_kegiatan' => 'Seminar November',
            'tanggal_pelaksanaan' => '2026-11-14',
            'status_kegiatan' => 'selesai',
            'created_at' => now()->subDay(),
        ]);

        $response = $this->get('/kegiatan');

        $response->assertOk();
        $response->assertInertia(function ($page) use ($upcomingSoon, $completedNewerDateOlderRecord, $completedOlderDateNewerRecord) {
            $page->component('Kegiatan')
                ->where('kegiatans.data.0.kegiatan_id', $upcomingSoon->kegiatan_id)
                ->where('kegiatans.data.1.kegiatan_id', $completedNewerDateOlderRecord->kegiatan_id)
                ->where('kegiatans.data.2.kegiatan_id', $completedOlderDateNewerRecord->kegiatan_id);
        });
    }

    public function test_show_renders_kegiatan(): void
    {
        $other = Kegiatan::factory()->create(['nama_kegiatan' => 'Agenda Lain']);
        $kegiatan = Kegiatan::factory()->create([
            'tanggal_pelaksanaan' => '2026-08-12',
            'waktu_pelaksanaan' => '09:00 - 15:00 WIB',
            'lokasi_kegiatan' => 'Aula GSC POLINDRA',
            'target_sasaran' => 'Mahasiswa Umum',
            'tautan_pendaftaran' => 'https://forms.gle/example',
        ]);

        $response = $this->get('/kegiatan/'.$kegiatan->kegiatan_id);

        $response->assertOk();
        $response->assertInertia(function ($page) use ($kegiatan, $other) {
            $page->component('KegiatanDetail')
                ->where('kegiatan.kegiatan_id', $kegiatan->kegiatan_id)
                ->where('kegiatan.tanggal_pelaksanaan', '2026-08-12')
                ->where('kegiatan.waktu_pelaksanaan', '09:00 - 15:00 WIB')
                ->where('kegiatan.lokasi_kegiatan', 'Aula GSC POLINDRA')
                ->where('kegiatan.target_sasaran', 'Mahasiswa Umum')
                ->where('kegiatan.tautan_pendaftaran', 'https://forms.gle/example')
                ->has('relatedKegiatans', 1)
                ->where('relatedKegiatans.0.kegiatan_id', $other->kegiatan_id);
        });
    }

    public function test_store_creates_kegiatan_when_authenticated(): void
    {
        $user = User::factory()->bph()->create();
        $data = [
            'nama_kegiatan' => 'Lomba Coding HMIF',
            'deskripsi_kegiatan' => 'Lomba tahunan tingkat prodi.',
            'tanggal_pelaksanaan' => now()->addDays(7)->toDateString(),
            'status_kegiatan' => 'rencana',
        ];

        $response = $this->actingAs($user)->from(route('kegiatan.index'))->post('/kegiatan', $data);

        $response->assertRedirect(route('kegiatan.index'));
        $this->assertDatabaseHas('kegiatan', ['nama_kegiatan' => 'Lomba Coding HMIF']);
    }

    public function test_non_admin_user_cannot_create_kegiatan(): void
    {
        $user = User::factory()->create();
        $data = [
            'nama_kegiatan' => 'Unauthorized Event',
            'deskripsi_kegiatan' => 'Should be forbidden.',
            'tanggal_pelaksanaan' => now()->addDays(7)->toDateString(),
            'status_kegiatan' => 'rencana',
        ];

        $this->actingAs($user)->post('/kegiatan', $data)->assertForbidden();
    }

    public function test_update_modifies_kegiatan(): void
    {
        $user = User::factory()->bph()->create();
        $kegiatan = Kegiatan::factory()->create(['nama_kegiatan' => 'Old Name']);
        $data = [
            'nama_kegiatan' => 'New Name',
            'deskripsi_kegiatan' => 'New Desc',
            'tanggal_pelaksanaan' => now()->toDateString(),
            'waktu_pelaksanaan' => '13:00 - 16:00 WIB',
            'lokasi_kegiatan' => 'Lab Jaringan',
            'target_sasaran' => 'Anggota HIMATIF',
            'tautan_pendaftaran' => 'https://forms.gle/updated',
            'status_kegiatan' => 'berjalan',
        ];

        $response = $this->actingAs($user)->from(route('kegiatan.index'))->put('/kegiatan/'.$kegiatan->kegiatan_id, $data);

        $response->assertRedirect(route('kegiatan.index'));
        $this->assertDatabaseHas('kegiatan', [
            'kegiatan_id' => $kegiatan->kegiatan_id,
            'nama_kegiatan' => 'New Name',
            'waktu_pelaksanaan' => '13:00 - 16:00 WIB',
            'lokasi_kegiatan' => 'Lab Jaringan',
            'target_sasaran' => 'Anggota HIMATIF',
            'tautan_pendaftaran' => 'https://forms.gle/updated',
        ]);
    }

    public function test_destroy_deletes_kegiatan(): void
    {
        $user = User::factory()->bph()->create();
        $kegiatan = Kegiatan::factory()->create();

        $response = $this->actingAs($user)->from(route('kegiatan.index'))->delete('/kegiatan/'.$kegiatan->kegiatan_id);

        $response->assertRedirect(route('kegiatan.index'));
        $this->assertDatabaseMissing('kegiatan', ['kegiatan_id' => $kegiatan->kegiatan_id]);
    }

    public function test_kegiatan_seeder_is_idempotent_and_copies_images_to_public_storage(): void
    {
        Storage::fake('public');

        $this->seed(KegiatanSeeder::class);
        $this->seed(KegiatanSeeder::class);

        $this->assertDatabaseCount('kegiatan', 5);
        $this->assertDatabaseHas('kegiatan', [
            'nama_kegiatan' => 'PKPS 2026',
            'gambar_kegiatan' => 'kegiatan/pkps-2026.jpg',
        ]);
        Storage::disk('public')->assertExists('kegiatan/pkps-2026.jpg');
        Storage::disk('public')->assertExists('kegiatan/lkmm-m-2026.jpg');
    }
}
