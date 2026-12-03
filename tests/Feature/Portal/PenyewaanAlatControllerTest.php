<?php

namespace Tests\Feature\Portal;

use App\Models\Inventaris;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PenyewaanAlatControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_renders_without_authentication(): void
    {
        $response = $this->get('/penyewaan');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page->component('Inventory/Loans')->has('loans'));
    }

    public function test_guest_can_submit_loan_request_without_authentication(): void
    {
        $inventaris = Inventaris::factory()->baik()->create(['stok' => 5]);

        $response = $this->from(route('penyewaan-inventaris.show', $inventaris->inventaris_id))
            ->post('/penyewaan', [
                'inventaris_alat_id' => $inventaris->inventaris_id,
                'nama_peminjam' => 'Siti Aminah',
                'nim_organisasi' => '2305001 / TI-2B',
                'no_whatsapp' => '081234567890',
                'jumlah_pinjam' => 2,
                'tanggal_pinjam' => now()->toDateString(),
                'tanggal_kembali' => now()->addDays(3)->toDateString(),
                'keperluan' => 'Acara seminar teknologi',
            ]);

        $response->assertRedirect(route('penyewaan-inventaris.show', $inventaris->inventaris_id));
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('penyewaan_alats', [
            'inventaris_alat_id' => $inventaris->inventaris_id,
            'user_id' => null,
            'nama_peminjam' => 'Siti Aminah',
            'jumlah_pinjam' => 2,
            'status' => 'pending',
        ]);
        $this->assertSame(3, (int) $inventaris->fresh()->stok);
    }

    public function test_store_submits_loan_request_and_redirects(): void
    {
        $user = User::factory()->create();
        $inventaris = Inventaris::factory()->baik()->create(['stok' => 10]);

        $response = $this->actingAs($user)->from(route('penyewaan.index'))->post('/penyewaan', [
            'inventaris_alat_id' => $inventaris->inventaris_id,
            'nama_peminjam' => 'Ahmad Fauzi',
            'nim_organisasi' => '2305002 / Panitia',
            'no_whatsapp' => '081298765432',
            'jumlah_pinjam' => 2,
            'tanggal_pinjam' => now()->toDateString(),
            'tanggal_kembali' => now()->addDays(3)->toDateString(),
            'keperluan' => 'Dokumentasi kegiatan',
        ]);

        $response->assertRedirect(route('penyewaan.index'));
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('penyewaan_alats', [
            'inventaris_alat_id' => $inventaris->inventaris_id,
            'jumlah_pinjam' => 2,
            'status' => 'pending',
        ]);
        $this->assertSame(8, (int) $inventaris->fresh()->stok);
    }

    public function test_store_rejects_loan_when_stock_insufficient(): void
    {
        $user = User::factory()->create();
        $inventaris = Inventaris::factory()->create(['stok' => 1]);

        $response = $this->actingAs($user)->from(route('penyewaan.index'))->post('/penyewaan', [
            'inventaris_alat_id' => $inventaris->inventaris_id,
            'nama_peminjam' => 'Ahmad Fauzi',
            'nim_organisasi' => '2305002 / Panitia',
            'no_whatsapp' => '081298765432',
            'jumlah_pinjam' => 5,
            'tanggal_pinjam' => now()->toDateString(),
            'tanggal_kembali' => now()->addDays(3)->toDateString(),
            'keperluan' => 'Dokumentasi kegiatan',
        ]);

        $response->assertSessionHasErrors();
    }
}
