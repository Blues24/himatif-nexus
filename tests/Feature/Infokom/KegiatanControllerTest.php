<?php

namespace Tests\Feature\Infokom;

use App\Models\Kegiatan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KegiatanControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_renders_without_authentication(): void
    {
        $response = $this->get('/kegiatan');

        $response->assertOk();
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

    public function test_store_kegiatan_with_multiple_tautan(): void
    {
        $user = User::factory()->bph()->create();
        $data = [
            'nama_kegiatan' => 'Seminar TI 2026',
            'deskripsi_kegiatan' => 'Seminar tentang teknologi informasi terbaru.',
            'tanggal_pelaksanaan' => now()->addDays(14)->toDateString(),
            'waktu_pelaksanaan' => '09:00 - 16:00 WIB',
            'lokasi_kegiatan' => 'Aula GSC',
            'target_sasaran' => 'Mahasiswa TI',
            'status_kegiatan' => 'rencana',
            'takan_pendaftaran' => '',
            'tautan' => [
                [
                    'jenis' => 'gform',
                    'label' => 'Formulir Pendaftaran',
                    'url' => 'https://forms.gle/form1',
                    'urutan' => 0,
                ],
                [
                    'jenis' => 'gdrive',
                    'label' => 'Dokumentasi Foto',
                    'url' => 'https://drive.google.com/drive/folder/docs',
                    'urutan' => 1,
                ],
            ],
            'sync_tautan' => true,
        ];

        $response = $this->actingAs($user)->from(route('kegiatan.index'))->post('/kegiatan', $data);

        $response->assertRedirect(route('kegiatan.index'));
        $kegiatan = Kegiatan::where('nama_kegiatan', 'Seminar TI 2026')->first();
        $this->assertNotNull($kegiatan);

        // Assert multiple tautan rows created
        $this->assertDatabaseHas('kegiatan_tautan', [
            'kegiatan_id' => $kegiatan->kegiatan_id,
            'jenis' => 'gform',
            'label' => 'Formulir Pendaftaran',
            'url' => 'https://forms.gle/form1',
        ]);
        $this->assertDatabaseHas('kegiatan_tautan', [
            'kegiatan_id' => $kegiatan->kegiatan_id,
            'jenis' => 'gdrive',
            'label' => 'Dokumentasi Foto',
            'url' => 'https://drive.google.com/drive/folder/docs',
        ]);

        // Assert tautan_pendaftaran auto-synced to first gform
        $this->assertDatabaseHas('kegiatan', [
            'kegiatan_id' => $kegiatan->kegiatan_id,
            'tautan_pendaftaran' => 'https://forms.gle/form1',
        ]);
    }

    public function test_update_kegiatan_links_replace_existing(): void
    {
        $user = User::factory()->bph()->create();
        $kegiatan = Kegiatan::factory()->create([
            'tautan_pendaftaran' => 'https://forms.gle/old',
        ]);

        // Create existing tautan
        $kegiatan->tautan()->create([
            'jenis' => 'gform',
            'label' => 'Old Form',
            'url' => 'https://forms.gle/old',
            'urutan' => 0,
        ]);

        $data = [
            'nama_kegiatan' => $kegiatan->nama_kegiatan,
            'deskripsi_kegiatan' => $kegiatan->deskripsi_kegiatan,
            'tanggal_pelaksanaan' => $kegiatan->tanggal_pelaksanaan,
            'waktu_pelaksanaan' => $kegiatan->waktu_pelaksanaan,
            'lokasi_kegiatan' => $kegiatan->lokasi_kegiatan,
            'target_sasaran' => $kegiatan->target_sasaran,
            'status_kegiatan' => 'berjalan',
            'tautan' => [
                [
                    'jenis' => 'gform',
                    'label' => 'New Form',
                    'url' => 'https://forms.gle/new',
                    'urutan' => 0,
                ],
                [
                    'jenis' => 'gdrive',
                    'label' => 'New Drive Docs',
                    'url' => 'https://drive.google.com/drive/new',
                    'urutan' => 1,
                ],
            ],
            'sync_tautan' => true,
        ];

        $response = $this->actingAs($user)->from(route('kegiatan.index'))->put('/kegiatan/'.$kegiatan->kegiatan_id, $data);

        $response->assertRedirect(route('kegiatan.index'));

        // Old tautan should be deleted
        $this->assertDatabaseMissing('kegiatan_tautan', [
            'kegiatan_id' => $kegiatan->kegiatan_id,
            'url' => 'https://forms.gle/old',
        ]);

        // New tautan should exist
        $this->assertDatabaseHas('kegiatan_tautan', [
            'kegiatan_id' => $kegiatan->kegiatan_id,
            'jenis' => 'gform',
            'url' => 'https://forms.gle/new',
        ]);
        $this->assertDatabaseHas('kegiatan_tautan', [
            'kegiatan_id' => $kegiatan->kegiatan_id,
            'jenis' => 'gdrive',
            'url' => 'https://drive.google.com/drive/new',
        ]);

        // tautan_pendaftaran should update
        $this->assertDatabaseHas('kegiatan', [
            'kegiatan_id' => $kegiatan->kegiatan_id,
            'tautan_pendaftaran' => 'https://forms.gle/new',
        ]);
    }

    public function test_clear_all_tautan_with_sync_tautan_true(): void
    {
        $user = User::factory()->bph()->create();
        $kegiatan = Kegiatan::factory()->create([
            'tautan_pendaftaran' => 'https://forms.gle/existing',
        ]);

        // Create existing tautan
        $kegiatan->tautan()->createMany([
            ['jenis' => 'gform', 'label' => 'Existing Form', 'url' => 'https://forms.gle/existing', 'urutan' => 0],
            ['jenis' => 'gdrive', 'label' => 'Existing Drive', 'url' => 'https://drive.google.com/existing', 'urutan' => 1],
        ]);

        $data = [
            'nama_kegiatan' => $kegiatan->nama_kegiatan,
            'deskripsi_kegiatan' => $kegiatan->deskripsi_kegiatan,
            'tanggal_pelaksanaan' => $kegiatan->tanggal_pelaksanaan,
            'waktu_pelaksanaan' => $kegiatan->waktu_pelaksanaan,
            'lokasi_kegiatan' => $kegiatan->lokasi_kegiatan,
            'target_sasaran' => $kegiatan->target_sasaran,
            'status_kegiatan' => 'selesai',
            'tautan' => [], // Empty array to clear
            'sync_tautan' => true,
        ];

        $response = $this->actingAs($user)->from(route('kegiatan.index'))->put('/kegiatan/'.$kegiatan->kegiatan_id, $data);

        $response->assertRedirect(route('kegiatan.index'));

        // All tautan should be deleted
        $this->assertEquals(0, $kegiatan->fresh()->tautan()->count());
        $this->assertDatabaseHas('kegiatan', [
            'kegiatan_id' => $kegiatan->kegiatan_id,
            'tautan_pendaftaran' => null,
        ]);
    }

    public function test_update_kegiatan_keeps_existing_tautan_when_no_sync_tautan(): void
    {
        $user = User::factory()->bph()->create();
        $kegiatan = Kegiatan::factory()->create([
            'tautan_pendaftaran' => 'https://forms.gle/kegunaan',
        ]);

        // Create existing tautan
        $existingTautan = $kegiatan->tautan()->create([
            'jenis' => 'gdrive',
            'label' => 'Existing Drive',
            'url' => 'https://drive.google.com/existing',
            'urutan' => 0,
        ]);

        // Update WITH tautan_pendaftaran change but WITHOUT tautan array
        $data = [
            'nama_kegiatan' => $kegiatan->nama_kegiatan.' Updated',
            'deskripsi_kegiatan' => 'Updated desc',
            'tanggal_pelaksanaan' => now()->addDays(30)->toDateString(),
            'waktu_pelaksanaan' => $kegiatan->waktu_pelaksanaan,
            'lokasi_kegiatan' => $kegiatan->lokasi_kegiatan,
            'target_sasaran' => $kegiatan->target_sasaran,
            'tautan_pendaftaran' => 'https://forms.gle/new-link-from-form',
            'status_kegiatan' => 'berjalan',
        ];

        $response = $this->actingAs($user)->from(route('kegiatan.index'))->put('/kegiatan/'.$kegiatan->kegiatan_id, $data);

        $response->assertRedirect(route('kegiatan.index'));

        // Existing gdrive tautan should remain
        $this->assertDatabaseHas('kegiatan_tautan', [
            'id' => $existingTautan->id,
            'jenis' => 'gdrive',
        ]);

        // tautan_pendaftaran should update from form input
        $this->assertDatabaseHas('kegiatan', [
            'kegiatan_id' => $kegiatan->kegiatan_id,
            'tautan_pendaftaran' => 'https://forms.gle/new-link-from-form',
        ]);
    }

    public function test_store_rejects_invalid_jenis_tautan(): void
    {
        $user = User::factory()->bph()->create();
        $data = [
            'nama_kegiatan' => 'Test Event',
            'deskripsi_kegiatan' => 'Test desc',
            'tanggal_pelaksanaan' => now()->addDays(7)->toDateString(),
            'status_kegiatan' => 'rencana',
            'tautan' => [
                [
                    'jenis' => 'invalid_type',
                    'label' => 'Test',
                    'url' => 'https://example.com',
                ],
            ],
            'sync_tautan' => true,
        ];

        $response = $this->actingAs($user)->post('/kegiatan', $data);

        $response->assertSessionHasErrors(['tautan.0.jenis']);
    }

    public function test_store_rejects_non_http_url_in_tautan(): void
    {
        $user = User::factory()->bph()->create();
        $data = [
            'nama_kegiatan' => 'Test Event',
            'deskripsi_kegiatan' => 'Test desc',
            'tanggal_pelaksanaan' => now()->addDays(7)->toDateString(),
            'status_kegiatan' => 'rencana',
            'tautan' => [
                [
                    'jenis' => 'gform',
                    'label' => 'Test',
                    'url' => 'javascript:alert(1)',
                ],
            ],
            'sync_tautan' => true,
        ];

        $response = $this->actingAs($user)->post('/kegiatan', $data);

        $response->assertSessionHasErrors(['tautan.0.url']);
    }

    public function test_show_returns_tautan_in_inertia_props(): void
    {
        $other = Kegiatan::factory()->create(['nama_kegiatan' => 'Agenda Lain']);
        $kegiatan = Kegiatan::factory()->create(['tautan_pendaftaran' => 'https://forms.gle/example'])->refresh();

        // Create tautan
        $kegiatan->tautan()->createMany([
            ['jenis' => 'gform', 'label' => 'Formulir Pendaftaran', 'url' => 'https://forms.gle/form', 'urutan' => 0],
            ['jenis' => 'gdrive', 'label' => 'Dokumentasi', 'url' => 'https://drive.google.com/docs', 'urutan' => 1],
        ]);

        $response = $this->get('/kegiatan/'.$kegiatan->kegiatan_id);

        $response->assertOk();
        $response->assertInertia(function ($page) use ($kegiatan) {
            $page->component('KegiatanDetail')
                ->where('kegiatan.kegiatan_id', $kegiatan->kegiatan_id)
                ->has('kegiatan.tautan', 2)
                ->where('kegiatan.tautan.0.jenis', 'gform')
                ->where('kegiatan.tautan.1.jenis', 'gdrive');
        });
    }

    public function test_show_tautan_jenis_serializes_as_string(): void
    {
        $kegiatan = Kegiatan::factory()->create(['tautan_pendaftaran' => 'https://forms.gle/example'])->refresh();

        // Create tautan using string values (as from factory)
        $kegiatan->tautan()->createMany([
            ['jenis' => 'gform', 'label' => 'Formulir', 'url' => 'https://forms.gle/f1', 'urutan' => 0],
            ['jenis' => 'gdrive', 'label' => 'Drive', 'url' => 'https://drive.google.com/d1', 'urutan' => 1],
        ]);

        $response = $this->get('/kegiatan/'.$kegiatan->kegiatan_id);

        $response->assertOk();
        $response->assertInertia(function ($page) {
            // Verify jenis serializes as string 'gform' not enum object
            $page->where('kegiatan.tautan.0.jenis', 'gform')
                ->where('kegiatan.tautan.1.jenis', 'gdrive');
        });
    }

    public function test_store_rejects_duplicate_tautan_url(): void
    {
        $user = User::factory()->bph()->create();
        $data = [
            'nama_kegiatan' => 'Test Event',
            'deskripsi_kegiatan' => 'Test desc',
            'tanggal_pelaksanaan' => now()->addDays(7)->toDateString(),
            'status_kegiatan' => 'rencana',
            'tautan' => [
                [
                    'jenis' => 'gform',
                    'label' => 'First Form',
                    'url' => 'https://forms.gle/duplicate',
                    'urutan' => 0,
                ],
                [
                    'jenis' => 'gdrive',
                    'label' => 'Second Drive',
                    'url' => 'https://forms.gle/duplicate',
                    'urutan' => 1,
                ],
            ],
            'sync_tautan' => true,
        ];

        $response = $this->actingAs($user)->post('/kegiatan', $data);

        $response->assertSessionHasErrors(['tautan.1.url' => 'URL tautan tidak boleh duplikat.']);
    }

    public function test_store_rejects_duplicate_tautan_urutan(): void
    {
        $user = User::factory()->bph()->create();
        $data = [
            'nama_kegiatan' => 'Test Event',
            'deskripsi_kegiatan' => 'Test desc',
            'tanggal_pelaksanaan' => now()->addDays(7)->toDateString(),
            'status_kegiatan' => 'rencana',
            'tautan' => [
                [
                    'jenis' => 'gform',
                    'label' => 'First Form',
                    'url' => 'https://forms.gle/form1',
                    'urutan' => 0,
                ],
                [
                    'jenis' => 'gdrive',
                    'label' => 'Second Drive',
                    'url' => 'https://drive.google.com/docs',
                    'urutan' => 0, // Duplicate urutan
                ],
            ],
            'sync_tautan' => true,
        ];

        $response = $this->actingAs($user)->post('/kegiatan', $data);

        $response->assertSessionHasErrors(['tautan.1.urutan' => 'Urutan tautan tidak boleh duplikat.']);
    }

    public function test_update_kegiatan_reordering_succeeds_without_errors(): void
    {
        $user = User::factory()->bph()->create();
        $kegiatan = Kegiatan::factory()->create(['tautan_pendaftaran' => 'https://forms.gle/initial']);

        // Create initial tautan with specific urutan values
        $kegiatan->tautan()->createMany([
            ['jenis' => 'gform', 'label' => 'Form 1', 'url' => 'https://forms.gle/form1', 'urutan' => 0],
            ['jenis' => 'gdrive', 'label' => 'Drive 1', 'url' => 'https://drive.google.com/docs1', 'urutan' => 1],
        ]);

        // Update with reordered tautan (same URLs, different urutan)
        $data = [
            'nama_kegiatan' => $kegiatan->nama_kegiatan,
            'deskripsi_kegiatan' => $kegiatan->deskripsi_kegiatan,
            'tanggal_pelaksanaan' => $kegiatan->tanggal_pelaksanaan,
            'waktu_pelaksanaan' => $kegiatan->waktu_pelaksanaan,
            'lokasi_kegiatan' => $kegiatan->lokasi_kegiatan,
            'target_sasaran' => $kegiatan->target_sasaran,
            'status_kegiatan' => 'berjalan',
            'tautan' => [
                ['jenis' => 'gdrive', 'label' => 'Drive 1', 'url' => 'https://drive.google.com/docs1', 'urutan' => 0],
                ['jenis' => 'gform', 'label' => 'Form 1', 'url' => 'https://forms.gle/form1', 'urutan' => 1],
            ],
            'sync_tautan' => true,
        ];

        $response = $this->actingAs($user)->from(route('kegiatan.index'))->put('/kegiatan/'.$kegiatan->kegiatan_id, $data);

        $response->assertRedirect(route('kegiatan.index'));

        // Verify reordering succeeded
        $this->assertDatabaseHas('kegiatan_tautan', [
            'kegiatan_id' => $kegiatan->kegiatan_id,
            'jenis' => 'gdrive',
            'url' => 'https://drive.google.com/docs1',
            'urutan' => 0,
        ]);
        $this->assertDatabaseHas('kegiatan_tautan', [
            'kegiatan_id' => $kegiatan->kegiatan_id,
            'jenis' => 'gform',
            'url' => 'https://forms.gle/form1',
            'urutan' => 1,
        ]);
    }

    public function test_add_multiple_tautan_submits_unique_urutan_values(): void
    {
        $user = User::factory()->bph()->create();
        $data = [
            'nama_kegiatan' => 'Test Event Multiple Links',
            'deskripsi_kegiatan' => 'Test desc',
            'tanggal_pelaksanaan' => now()->addDays(7)->toDateString(),
            'status_kegiatan' => 'rencana',
            // Multiple additions without explicit urutan
            'tautan' => [
                ['jenis' => 'gform', 'label' => 'Form 1', 'url' => 'https://forms.gle/form1'],
                ['jenis' => 'gdrive', 'label' => 'Drive 1', 'url' => 'https://drive.google.com/docs1'],
                ['jenis' => 'gform', 'label' => 'Form 2', 'url' => 'https://forms.gle/form2'],
            ],
            'sync_tautan' => true,
        ];

        $response = $this->actingAs($user)->post('/kegiatan', $data);

        $response->assertSessionHasNoErrors();
        $kegiatan = Kegiatan::where('nama_kegiatan', 'Test Event Multiple Links')->first();

        // Server should have reindexed to sequential urutan
        $tautan = $kegiatan->tautan()->orderBy('urutan')->get();
        $this->assertEquals([0, 1, 2], $tautan->pluck('urutan')->toArray());
    }
}
