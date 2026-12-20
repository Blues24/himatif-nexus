<?php

namespace Tests\Feature;

use App\Jobs\CompressImageJob;
use App\Models\Produk;
use App\Models\User;
use App\Support\MediaStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MediaStorageTest extends TestCase
{
    use RefreshDatabase;

    public function test_storage_route_streams_file_from_configured_s3_media_disk(): void
    {
        config(['filesystems.media_disk' => 's3']);
        Storage::fake('s3');
        Storage::disk('s3')->put('kegiatan/poster.jpg', 'fake-image-bytes');

        $response = $this->get('/storage/kegiatan/poster.jpg');

        $response->assertOk();
        $response->assertHeader('Cache-Control', 'max-age=86400, public');
        $this->assertSame('fake-image-bytes', $response->streamedContent());
    }

    public function test_storage_route_returns_not_found_for_missing_or_traversal_paths(): void
    {
        config(['filesystems.media_disk' => 's3']);
        Storage::fake('s3');

        $this->get('/storage/kegiatan/does-not-exist.jpg')->assertNotFound();
        $this->get('/storage/../.env')->assertNotFound();
        $this->assertNull(MediaStorage::normalizePath('../.env'));
        $this->assertNull(MediaStorage::normalizePath('kegiatan\\poster.jpg'));
        $this->assertNull(MediaStorage::normalizePath(''));
    }

    public function test_upload_and_delete_use_configured_s3_media_disk(): void
    {
        Bus::fake([CompressImageJob::class]);
        config(['filesystems.media_disk' => 's3']);
        Storage::fake('s3');

        $user = User::factory()->bph()->create();
        $file = UploadedFile::fake()->image('hoodie.jpg', 800, 600);

        $this->actingAs($user)
            ->from(route('produk.index'))
            ->post('/produk', [
                'nama_produk' => 'Hoodie HIMATIF',
                'deskripsi_produk' => 'Hoodie resmi HIMATIF.',
                'harga_produk' => 150000,
                'stok_produk' => 25,
                'gambar_produk' => $file,
            ])
            ->assertRedirect(route('produk.index'));

        $expectedPath = 'produk/'.$file->hashName();
        Storage::disk('s3')->assertExists($expectedPath);

        $produk = Produk::query()->where('nama_produk', 'Hoodie HIMATIF')->firstOrFail();

        $this->actingAs($user)
            ->delete("/produk/{$produk->produk_id}")
            ->assertRedirect();

        Storage::disk('s3')->assertMissing($expectedPath);
    }
}
