<?php

namespace Tests\Feature;

use App\Mail\SiteMail;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Security hardening: headers, payment webhook safety, access control, injection. */
class SecurityTest extends TestCase
{
    use RefreshDatabase;

    private function order(array $attributes = []): Order
    {
        return Order::query()->create($attributes + [
            'status' => 'pending', 'payment_method' => 'razorpay', 'payment_status' => 'unpaid', 'subtotal' => 2000, 'total' => 2000,
            'razorpay_order_id' => 'order_SEC1', 'customer_name' => 'Priya', 'customer_email' => 'priya@example.test', 'customer_phone' => '9876543210',
            'shipping_address' => ['line1' => '12 Road', 'city' => 'Chennai', 'state' => 'TN', 'postcode' => '600119'],
        ]);
    }

    private function webhook(array $payload, string $eventId): \Illuminate\Testing\TestResponse
    {
        config(['services.razorpay.webhook_secret' => 'hook_secret']);
        $body = json_encode($payload);

        return $this->call('POST', '/razorpay/webhook', [], [], [], $this->transformHeadersToServerVars([
            'X-Razorpay-Signature' => hash_hmac('sha256', $body, 'hook_secret'), 'X-Razorpay-Event-Id' => $eventId, 'CONTENT_TYPE' => 'application/json',
        ]), $body);
    }

    public function test_security_headers_are_sent(): void
    {
        $response = $this->get('/');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->assertStringContainsString('geolocation=()', $response->headers->get('Permissions-Policy'));

        $this->get('/admin/login')->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $this->assertNull($this->get('/')->headers->get('Strict-Transport-Security')); // plain http in tests
        $this->get('https://localhost/')->assertHeader('Strict-Transport-Security');
    }

    public function test_pages_behind_a_login_are_not_cached(): void
    {
        $this->assertStringNotContainsString('no-store', (string) $this->get('/shop')->headers->get('Cache-Control'));

        $this->actingAs(User::factory()->create())->get('/account')->assertHeader('Cache-Control', 'no-store, private');
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $this->actingAs($admin, 'admin')->get('/admin')->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_webhook_rejects_missing_or_forged_signatures(): void
    {
        config(['services.razorpay.webhook_secret' => 'hook_secret']);
        $order = $this->order();
        $body = json_encode(['event' => 'payment.captured', 'payload' => ['payment' => ['entity' => ['id' => 'pay_X', 'order_id' => 'order_SEC1', 'amount' => 200000, 'status' => 'captured']]]]);

        $this->call('POST', '/razorpay/webhook', [], [], [], ['CONTENT_TYPE' => 'application/json'], $body)->assertStatus(400);
        $this->call('POST', '/razorpay/webhook', [], [], [], $this->transformHeadersToServerVars(['X-Razorpay-Signature' => 'forged']) + ['CONTENT_TYPE' => 'application/json'], $body)->assertStatus(400);

        // No webhook secret configured → everything is rejected (never "open").
        config(['services.razorpay.webhook_secret' => null]);
        $this->call('POST', '/razorpay/webhook', [], [], [], $this->transformHeadersToServerVars(['X-Razorpay-Signature' => hash_hmac('sha256', $body, '')]) + ['CONTENT_TYPE' => 'application/json'], $body)->assertStatus(400);

        $this->assertSame('unpaid', $order->fresh()->payment_status);
        $this->assertSame(0, Payment::query()->count());
    }

    public function test_webhook_ignores_a_payment_with_the_wrong_amount(): void
    {
        Mail::fake();
        $order = $this->order();

        $this->webhook(['event' => 'payment.captured', 'payload' => ['payment' => ['entity' => ['id' => 'pay_LOW', 'order_id' => 'order_SEC1', 'amount' => 100, 'status' => 'captured']]]], 'evt_low')
            ->assertOk()->assertJson(['status' => 'amount mismatch']);
        $this->assertSame('unpaid', $order->fresh()->payment_status);
        $this->assertSame(0, Payment::query()->count());

        $this->webhook(['event' => 'payment.captured', 'payload' => ['payment' => ['entity' => ['id' => 'pay_OK', 'order_id' => 'order_SEC1', 'amount' => 200000, 'status' => 'captured']]]], 'evt_ok')->assertOk();
        $this->assertSame('paid', $order->fresh()->payment_status);
    }

    public function test_forged_browser_confirmation_cannot_mark_a_paid_order_failed_or_unpaid_order_paid(): void
    {
        config(['services.razorpay.key_secret' => 'test_secret']);
        $customer = User::factory()->create();
        $order = $this->order(['user_id' => $customer->id, 'payment_status' => 'paid']);

        $this->actingAs($customer)->post(route('checkout.verify', $order), ['razorpay_payment_id' => 'pay_1', 'razorpay_order_id' => 'order_SEC1', 'razorpay_signature' => 'forged']);
        $this->assertSame('paid', $order->fresh()->payment_status);

        // Signature made for a different order id is rejected.
        $other = $this->order(['user_id' => $customer->id, 'razorpay_order_id' => 'order_SEC2']);
        $this->post(route('checkout.verify', $other), ['razorpay_payment_id' => 'pay_2', 'razorpay_order_id' => 'order_SEC1', 'razorpay_signature' => hash_hmac('sha256', 'order_SEC1|pay_2', 'test_secret')]);
        $this->assertNotSame('paid', $other->fresh()->payment_status);
    }

    public function test_orders_and_payments_are_private(): void
    {
        $owner = User::factory()->create();
        $order = $this->order(['user_id' => $owner->id]);
        $stranger = User::factory()->create();

        $this->actingAs($stranger)->get(route('checkout.pay', $order))->assertNotFound();
        $this->get(route('account.orders.show', $order))->assertNotFound();
        $this->post(route('account.orders.cancel', $order))->assertNotFound();
        $this->post(route('checkout.verify', $order), [])->assertNotFound();

        foreach (['/admin', '/admin/orders', '/admin/payments', '/admin/settings', '/admin/products'] as $url) {
            $this->get($url)->assertRedirect('/admin/login');
        }
        $this->get('/admin/login')->assertOk();
    }

    public function test_customers_cannot_make_themselves_admin(): void
    {
        $this->postJson('/register', [
            'name' => 'Mallory', 'email' => 'mallory@example.test', 'password' => 'printing42', 'password_confirmation' => 'printing42',
            'terms' => true, 'is_admin' => true,
        ])->assertOk();
        $this->assertFalse(User::query()->where('email', 'mallory@example.test')->sole()->is_admin);

        $customer = User::query()->where('email', 'mallory@example.test')->sole();
        $this->actingAs($customer)->put('/account', ['name' => 'Mallory', 'email' => 'mallory@example.test', 'is_admin' => 1])->assertRedirect();
        $this->assertFalse($customer->fresh()->is_admin);
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_login_is_rate_limited(): void
    {
        User::factory()->create(['email' => 'priya@example.test']);
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/login', ['email' => 'priya@example.test', 'password' => 'wrong'])->assertUnprocessable();
        }
        $this->postJson('/login', ['email' => 'priya@example.test', 'password' => 'password'])->assertUnprocessable()->assertJsonPath('errors.email.0', fn ($m) => str_contains($m, 'Too many attempts'));
    }

    public function test_email_subjects_cannot_carry_header_injection(): void
    {
        $mail = new SiteMail('enquiry-received', "New enquiry\r\nBcc: attacker@example.test", ['enquiry' => new \App\Models\Enquiry]);

        $this->assertSame('New enquiry Bcc: attacker@example.test', $mail->envelope()->subject);
    }

    public function test_user_content_is_escaped_on_the_site(): void
    {
        $this->postJson('/enquiries', ['name' => '<script>alert(1)</script>', 'email' => 'x@example.test', 'subject' => 'Other', 'message' => 'Please <b>call</b> me about <img src=x onerror=alert(1)>.'])->assertOk();
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $enquiry = \App\Models\Enquiry::query()->sole();

        $this->actingAs($admin, 'admin')->get("/admin/enquiries/{$enquiry->id}")->assertDontSee('<script>alert(1)</script>', false)->assertDontSee('<img src=x', false)->assertSee('&lt;script&gt;', false);
    }
}
