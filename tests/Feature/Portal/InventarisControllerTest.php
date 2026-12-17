<?php

namespace Tests\Feature\Portal;

use App\Models\Inventaris;
use App\Models\User;
use Database\Seeders\InventarisSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InventarisControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_renders_without_authentication(): void
    {
        $response = $this->get('/inventaris');

        $response->assertOk();
        $response->assertInertia(function ($page) {
            $page->component('Inventory/Index')
                ->has('baik')
                ->has('rusak')
                ->has('hilang');
        });
    }

    public function test_unauthenticated_user_cannot_create_inventaris(): void
    {
        $this->from(route('inventaris.index'))->post('/inventaris', [
            'nama_barang' => 'Test Item',
            'stok' => 10,
            'kondisi' => 'baik',
        ])->assertRedirect();
    }

    public function test_store_creates_inventaris_and_redirects(): void
    {
        $user = User::factory()->bph()->create();

        $response = $this->actingAs($user)->from(route('inventaris.index'))->post('/inventaris', [
            'nama_barang' => 'Laptop Asus',
            'stok' => 5,
            'kondisi' => 'baik',
        ]);

        $response->assertRedirect(route('inventaris.index'));
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('inventaris_alat', ['nama_barang' => 'Laptop Asus']);
    }

    public function test_store_rejects_missing_required_fields(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->from(route('inventaris.index'))->post('/inventaris', [
            'nama_barang' => '',
            'stok' => 0,
            'kondisi' => 'invalid',
        ]);

        $response->assertSessionHasErrors(['nama_barang', 'kondisi']);
    }

    public function test_unauthenticated_user_cannot_edit_inventaris(): void
    {
        $item = Inventaris::factory()->create();

        $this->from(route('inventaris.edit', $item->inventaris_id))->put('/inventaris/'.$item->inventaris_id, [
            'nama_barang' => 'Updated',
        ])->assertRedirect();
    }

    public function test_update_changes_inventaris_attributes(): void
    {
        $user = User::factory()->bph()->create();
        $item = Inventaris::factory()->create(['nama_barang' => 'Original', 'stok' => 5]);

        $response = $this->actingAs($user)->from(route('inventaris.edit', $item->inventaris_id))->put('/inventaris/'.$item->inventaris_id, [
            'nama_barang' => 'Updated',
            'stok' => 10,
            'kondisi' => 'rusak',
        ]);

        $response->assertRedirect(route('inventaris.edit', $item->inventaris_id));
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('inventaris_alat', [
            'inventaris_id' => $item->inventaris_id,
            'nama_barang' => 'Updated',
            'stok' => 10,
        ]);
    }

    public function test_unauthenticated_user_cannot_delete_inventaris(): void
    {
        $item = Inventaris::factory()->create();

        $this->delete('/inventaris/'.$item->inventaris_id)->assertRedirect();
    }

    public function test_destroy_removes_inventaris(): void
    {
        $user = User::factory()->bph()->create();
        $item = Inventaris::factory()->create();

        $response = $this->actingAs($user)->delete('/inventaris/'.$item->inventaris_id);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertDatabaseMissing('inventaris_alat', ['inventaris_id' => $item->inventaris_id]);
    }

    public function test_inventaris_seeder_is_idempotent_and_copies_images_to_public_storage(): void
    {
        Storage::fake('public');

        $this->seed(InventarisSeeder::class);
        $this->seed(InventarisSeeder::class);

        $this->assertDatabaseCount('inventaris_alat', 5);
        $this->assertDatabaseHas('inventaris_alat', [
            'nama_barang' => 'Handy Talky (HT)',
            'gambar_barang' => 'inventaris/handy-talky.jpg',
        ]);

        Storage::disk('public')->assertExists('inventaris/handy-talky.jpg');
        Storage::disk('public')->assertExists('inventaris/proyektor-epson.webp');
        Storage::disk('public')->assertExists('inventaris/megaphone.webp');
        Storage::disk('public')->assertExists('inventaris/baterai-kamera.jpg');
        Storage::disk('public')->assertExists('inventaris/kamera-canon.jpg');
    }
}
