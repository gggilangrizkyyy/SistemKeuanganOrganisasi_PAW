<?php

namespace Tests\Feature\Security;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AuthenticationSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_dashboard(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_login_failure_uses_generic_message(): void
    {
        $user = User::factory()->create();

        $response = $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'password-salah',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors(['email' => trans('auth.failed')]);
    }

    public function test_login_is_throttled_after_five_failures(): void
    {
        $email = 'throttle@himatif.test';
        RateLimiter::clear($email.'|127.0.0.1');

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post('/login', [
                'email' => $email,
                'password' => 'password-salah',
            ]);
        }

        $response = $this->post('/login', [
            'email' => $email,
            'password' => 'password-salah',
        ]);

        $response->assertStatus(429);
        $response->assertSee('Terlalu banyak percobaan masuk');
    }

    public function test_authenticated_pages_are_not_cached(): void
    {
        $user = User::factory()->bendahara()->create();

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertOk();
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertSame('no-cache', $response->headers->get('Pragma'));
    }

    public function test_logout_invalidates_session_and_protects_dashboard(): void
    {
        $user = User::factory()->bendahara()->create();

        $this->actingAs($user)->post('/logout')->assertRedirect('/');
        $this->assertGuest();

        $this->get('/dashboard')->assertRedirect('/login');
    }
}
