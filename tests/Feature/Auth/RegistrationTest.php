<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_registration_screen_is_disabled(): void
    {
        $this->assertFalse(Route::has('register'));
        $this->get('/register')->assertNotFound();
        $this->get('/login')->assertDontSee('/register');
    }

    public function test_public_registration_cannot_create_a_user(): void
    {
        $this->assertFalse(Route::has('register.store'));
        $this->post('/register', [
            'name' => 'Test Player',
            'email' => 'player@example.test',
            'password' => 'example-password',
            'password_confirmation' => 'example-password',
        ])->assertNotFound();

        $this->assertGuest();
        $this->assertDatabaseCount(User::class, 0);
    }
}
