<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_open_public_pages_without_redirect_to_login(): void
    {
        foreach ([
            '/',
            '/beranda',
            '/informasi',
            '/kegiatan',
            '/penyewaan-inventaris',
            '/produk',
        ] as $uri) {
            $this->get($uri)->assertOk();
        }
    }

    public function test_guest_dashboard_request_redirects_to_beranda(): void
    {
        $this->get('/dashboard')->assertRedirect(route('beranda', absolute: false));
    }

    public function test_non_admin_dashboard_request_redirects_to_beranda(): void
    {
        $user = User::factory()->member()->create();

        $this->actingAs($user)->get('/dashboard')
            ->assertRedirect(route('beranda', absolute: false));
    }

    public function test_admin_dashboard_request_redirects_to_admin_dashboard(): void
    {
        $user = User::factory()->bph()->create();

        $this->actingAs($user)->get('/dashboard')
            ->assertRedirect(route('admin.dashboard.index', absolute: false));
    }
}
