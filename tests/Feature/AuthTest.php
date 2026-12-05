<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_and_gets_virtual_portfolio(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Budi',
            'email' => 'budi@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        $user = User::where('email', 'budi@example.com')->firstOrFail();
        $this->assertNotSame('secret123', $user->password);
        $this->assertTrue(Hash::check('secret123', $user->password));
        $this->assertNotNull($user->portfolio);
        $this->assertEquals((float) config('stocksense.initial_balance'), $user->portfolio->cash_balance);
    }

    public function test_registration_validates_input(): void
    {
        $this->post(route('register.store'), [
            'name' => '',
            'email' => 'bukan-email',
            'password' => '123',
            'password_confirmation' => '456',
        ])->assertSessionHasErrors(['name', 'email', 'password']);

        $this->assertGuest();
    }

    public function test_user_can_login(): void
    {
        $user = User::factory()->create();

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_with_wrong_password_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'salah-banget'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_protected_pages_redirect_guests_to_login(): void
    {
        foreach (['/dashboard', '/stocks', '/predictions', '/evaluation', '/portfolio', '/portfolio/history', '/watchlist', '/profile'] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
    }

    public function test_user_can_logout(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('logout'))->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
