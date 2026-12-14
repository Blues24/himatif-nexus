<?php

namespace Tests\Feature;

use App\Models\Formatif;
use App\Models\Kegiatan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BerandaTest extends TestCase
{
    use RefreshDatabase;

    public function test_beranda_includes_latest_kegiatans_and_published_informasi(): void
    {
        $author = User::factory()->create();
        Kegiatan::factory()->count(5)->create();

        $published = Formatif::factory()->create([
            'user_id' => $author->user_uuid,
            'judul' => 'Warta Resmi Terbit',
            'status' => 'publish',
        ]);

        Formatif::factory()->create([
            'user_id' => $author->user_uuid,
            'judul' => 'Artikel Masih Draft',
            'status' => 'draft',
        ]);

        $response = $this->get(route('beranda'));

        $response->assertOk();
        $response->assertInertia(function ($page) use ($published) {
            $page->component('Dashboard')
                ->has('latestKegiatans', 4)
                ->has('latestArticles', 1)
                ->where('latestArticles.0.formatif_id', $published->formatif_id);
        });
    }

    public function test_dashboard_route_matches_beranda_synced_feed(): void
    {
        $author = User::factory()->create();
        $kegiatan = Kegiatan::factory()->create(['nama_kegiatan' => 'Seminar AI']);
        $article = Formatif::factory()->create([
            'user_id' => $author->user_uuid,
            'judul' => 'Info Hackathon',
            'status' => 'publish',
        ]);

        // Non-admin guest: GET /dashboard redirects to beranda with synced feed
        $response = $this->followingRedirects()->get(route('dashboard'));
        $response->assertOk();
        $response->assertInertia(function ($page) use ($kegiatan, $article) {
            $page->component('Dashboard')
                ->has('latestKegiatans', 1)
                ->where('latestKegiatans.0.kegiatan_id', $kegiatan->kegiatan_id)
                ->has('latestArticles', 1)
                ->where('latestArticles.0.formatif_id', $article->formatif_id);
        });
    }

    public function test_beranda_alt_returns_200_with_synced_feed(): void
    {
        $author = User::factory()->create();
        $kegiatan = Kegiatan::factory()->create(['nama_kegiatan' => 'Seminar AI']);
        $article = Formatif::factory()->create([
            'user_id' => $author->user_uuid,
            'judul' => 'Info Hackathon',
            'status' => 'publish',
        ]);

        $response = $this->get(route('beranda.alt'));
        $response->assertOk();
        $response->assertInertia(function ($page) use ($kegiatan, $article) {
            $page->component('Dashboard')
                ->has('latestKegiatans', 1)
                ->where('latestKegiatans.0.kegiatan_id', $kegiatan->kegiatan_id)
                ->has('latestArticles', 1)
                ->where('latestArticles.0.formatif_id', $article->formatif_id);
        });
    }
}
