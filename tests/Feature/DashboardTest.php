<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_users_can_visit_the_dashboard(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->get(route('dashboard'));
        $response->assertOk()
            ->assertDontSeeText('Repository')
            ->assertDontSeeText('Platform')
            ->assertSee(route('dashboard', ['view' => 'runs']))
            ->assertSee(route('dashboard').'#log-run')
            ->assertSee('href="'.route('about').'"', false)
            ->assertSeeText('How to play')
            ->assertDontSee('starter-kit');

        $this->get(route('about'))->assertOk()
            ->assertSeeText('Stats breakdown')
            ->assertSee('aria-label="Main menu"', false);
    }

    public function test_navigation_respects_authentication_and_admin_access(): void
    {
        $this->get('/')->assertSeeText('Log in')->assertSeeText('Install Parki Run')
            ->assertDontSeeText('Admin CMS')->assertDontSeeText('Log out')->assertDontSee(route('profile.edit'));

        foreach ([false, true] as $admin) {
            $this->actingAs(User::factory()->create(['is_admin' => $admin]));
            foreach (['home', 'about', 'dashboard', 'history', 'profile.edit'] as $route) {
                $page = $this->get(route($route))->assertOk()
                    ->assertSeeText('Yearly history')->assertSee(route('profile.edit'))
                    ->assertSee('data-install-parki')->assertSee('id="install-pwa"', false)
                    ->assertSee('aria-current="page"', false)
                    ->assertSee(route('logout'))->assertDontSee('data-flux-sidebar');
                $this->assertSame(1, substr_count($page->getContent(), 'data-test="logout-button"'));
                $this->assertSame($admin, str_contains($page->getContent(), 'Admin CMS'));
            }
        }
    }
}
