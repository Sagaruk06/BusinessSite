<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200)
            ->assertSee('Start Your Business Journey')
            ->assertSee('name="password_confirmation"', false)
            ->assertSee('action="'.route('register').'"', false)
            ->assertSee('Already have an account?')
            ->assertSee('href="'.route('login').'"', false)
            ->assertDontSee('Welcome Back')
            ->assertDontSee('data-auth-scene');
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_registration_validation_errors_are_rendered(): void
    {
        $response = $this->from('/register')->followingRedirects()->post('/register', [
            'name' => 'Test User',
            'email' => 'new@example.com',
            'password' => 'password',
            'password_confirmation' => 'different-password',
        ]);

        $response->assertOk()
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('password field confirmation does not match');
    }
}
