<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** El login no guarda ni sugiere usuarios y no deja la sesión «recordada» en el navegador. */
class LoginPrivacyTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_does_not_remember_users(): void
    {
        $res = $this->get('/login')->assertOk()
            ->assertDontSee('Mantener sesión iniciada')
            ->assertDontSee('name="remember"', false)
            ->assertDontSee('autocomplete="username"', false)
            ->assertDontSee('autocomplete="current-password"', false)
            ->assertSee('autocomplete="off"', false);
        $this->assertStringContainsString('no-store', $res->headers->get('Cache-Control'));

        // Tras un error tampoco se vuelve a escribir el correo
        $this->post('/login', ['email' => 'nadie@demo.test', 'password' => 'x'])->assertSessionHasErrors('email');
        $this->get('/login')->assertDontSee('nadie@demo.test');
    }

    public function test_login_never_sets_a_remember_cookie(): void
    {
        $user = User::factory()->role('admin')->create(['password' => 'secreto123', 'remember_token' => null]);

        $res = $this->post('/login', ['email' => $user->email, 'password' => 'secreto123', 'remember' => 'on'])->assertRedirect();

        $this->assertAuthenticatedAs($user);
        foreach ($res->headers->getCookies() as $cookie) {
            $this->assertStringStartsNotWith('remember_', $cookie->getName());
        }
        $this->assertNull($user->fresh()->remember_token);
    }
}
