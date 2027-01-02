<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PwaManifestTest extends TestCase
{
    use RefreshDatabase;

    public function test_manifest_route_returns_valid_web_app_manifest(): void
    {
        $response = $this->get(route('pwa.manifest'));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/manifest+json');
        $response->assertJson([
            'name' => config('app.name'),
            'short_name' => config('app.name'),
            'display' => 'standalone',
            'start_url' => '/',
        ]);
    }

    public function test_public_menu_offers_installation_without_a_promotional_card(): void
    {
        foreach (['home', 'about'] as $route) {
            $this->get(route($route))
                ->assertOk()
                ->assertSeeInOrder(['Main menu', 'data-install-parki', 'Install Parki Run', '</header>'], false)
                ->assertSeeText('iPhone or iPad')
                ->assertSeeText('Android')
                ->assertDontSeeText('Add to your home screen');
        }
    }
}
