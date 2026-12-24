<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteLockTest extends TestCase
{
    use RefreshDatabase;

    public function test_site_is_open_when_no_lock_is_set(): void
    {
        $this->get('/')->assertOk();
    }

    public function test_locked_site_asks_for_the_password(): void
    {
        config(['artform.site_lock.user' => 'preview', 'artform.site_lock.password' => 'secret-pass']);
        $auth = fn (string $user, string $pass) => ['Authorization' => 'Basic '.base64_encode("$user:$pass")];

        $this->get('/')->assertUnauthorized()->assertHeader('WWW-Authenticate');
        $this->get('/admin/login')->assertUnauthorized();
        $this->get('/', $auth('preview', 'wrong'))->assertUnauthorized();
        $this->get('/', $auth('preview', 'secret-pass'))->assertOk();

        // Razorpay's webhook and the health check stay reachable (the webhook still checks its own signature).
        $this->postJson('/razorpay/webhook', [])->assertStatus(400);
        $this->get('/up')->assertOk();
    }
}
