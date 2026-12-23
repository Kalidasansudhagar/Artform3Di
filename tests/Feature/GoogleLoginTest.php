<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Mockery;
use Tests\TestCase;

/** "Continue with Google" for customers. Google itself is simulated. */
class GoogleLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.google.client_id' => 'test-client', 'services.google.client_secret' => 'test-secret']);
    }

    private function googleReturns(array $raw): void
    {
        $user = (new GoogleUser)->setRaw($raw)->map([
            'id' => $raw['sub'], 'name' => $raw['name'] ?? null, 'email' => $raw['email'] ?? null, 'avatar' => null,
        ]);
        $provider = Mockery::mock(\Laravel\Socialite\Two\GoogleProvider::class);
        $provider->shouldReceive('redirectUrl')->andReturnSelf();
        $provider->shouldReceive('user')->andReturn($user);
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);
    }

    public function test_button_shows_only_when_google_is_set_up(): void
    {
        $this->get('/login')->assertSee('Continue with Google')->assertSee(route('auth.google'), false);
        $this->get('/register')->assertSee('Sign up with Google');

        config(['services.google.client_id' => null]);
        $this->get('/login')->assertDontSee('Continue with Google');
        $this->get('/auth/google')->assertNotFound();
    }

    public function test_redirects_to_google(): void
    {
        $this->get('/auth/google')->assertRedirectContains('accounts.google.com');
    }

    public function test_new_google_user_gets_a_customer_account(): void
    {
        $this->googleReturns(['sub' => 'g-123', 'name' => 'Priya Raman', 'email' => 'Priya@Gmail.com', 'email_verified' => true]);

        $this->get('/auth/google/callback?code=x&state=y')->assertRedirect(route('account'));

        $user = User::query()->sole();
        $this->assertSame(['priya@gmail.com', 'g-123', false], [$user->email, $user->google_id, $user->is_admin]);
        $this->assertNotNull($user->email_verified_at);
        $this->assertAuthenticatedAs($user, 'web');
        $this->assertGuest('admin');
    }

    public function test_existing_customer_is_linked_by_email(): void
    {
        $customer = User::factory()->create(['email' => 'priya@gmail.com']);
        $this->googleReturns(['sub' => 'g-555', 'name' => 'Priya', 'email' => 'priya@gmail.com', 'email_verified' => true]);

        $this->get('/auth/google/callback')->assertRedirect(route('account'));

        $this->assertSame(1, User::query()->count());
        $this->assertSame('g-555', $customer->fresh()->google_id);
        $this->assertAuthenticatedAs($customer, 'web');
    }

    public function test_admin_accounts_and_unverified_emails_cannot_use_google(): void
    {
        $admin = User::factory()->create(['email' => 'artform3di@gmail.com']);
        $admin->forceFill(['is_admin' => true])->save();

        $this->googleReturns(['sub' => 'g-admin', 'name' => 'Artform', 'email' => 'artform3di@gmail.com', 'email_verified' => true]);
        $this->get('/auth/google/callback')->assertRedirect(route('login'))->assertSessionHas('notice');
        $this->assertGuest('web');
        $this->assertGuest('admin');
        $this->assertNull($admin->fresh()->google_id);
    }

    public function test_unverified_google_email_is_refused(): void
    {
        $this->googleReturns(['sub' => 'g-9', 'name' => 'X', 'email' => 'x@example.test', 'email_verified' => false]);
        $this->get('/auth/google/callback')->assertRedirect(route('login'));
        $this->assertDatabaseCount('users', 0);
        $this->assertGuest('web');
    }

    public function test_cancelled_google_sign_in_goes_back_to_login(): void
    {
        $provider = Mockery::mock(\Laravel\Socialite\Two\GoogleProvider::class);
        $provider->shouldReceive('redirectUrl')->andReturnSelf();
        $provider->shouldReceive('user')->andThrow(new \Laravel\Socialite\Two\InvalidStateException);
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

        $this->get('/auth/google/callback?error=access_denied')->assertRedirect(route('login'))->assertSessionHas('notice');
    }
}
