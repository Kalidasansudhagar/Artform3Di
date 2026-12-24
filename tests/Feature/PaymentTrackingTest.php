<?php

namespace Tests\Feature;

use App\Models\Enquiry;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentLink;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Admin → Payments (tracking every payment) and Admin → Payment links. */
class PaymentTrackingTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        return $admin;
    }

    protected function setUp(): void
    {
        parent::setUp();
        config(['artform.features.payment_links' => true]);
    }

    private function enableRazorpay(): void
    {
        config(['services.razorpay' => ['key_id' => 'rzp_test_key', 'key_secret' => 'test_secret', 'webhook_secret' => 'hook_secret']]);
    }

    private function webhook(array $payload, string $eventId): \Illuminate\Testing\TestResponse
    {
        $body = json_encode($payload);

        return $this->call('POST', '/razorpay/webhook', [], [], [], $this->transformHeadersToServerVars([
            'X-Razorpay-Signature' => hash_hmac('sha256', $body, 'hook_secret'), 'X-Razorpay-Event-Id' => $eventId, 'CONTENT_TYPE' => 'application/json',
        ]), $body);
    }

    private function razorpayOrder(): Order
    {
        Http::fake([
            'api.razorpay.com/v1/orders' => Http::response(['id' => 'order_T1']),
            'api.razorpay.com/v1/payments/pay_1' => Http::response([
                'id' => 'pay_1', 'order_id' => 'order_T1', 'amount' => 200000, 'currency' => 'INR', 'status' => 'captured', 'method' => 'card',
                'card' => ['network' => 'Visa', 'last4' => '1111'], 'email' => 'priya@example.test', 'contact' => '+919876543210', 'fee' => 4720, 'created_at' => now()->timestamp,
            ]),
        ]);
        Product::query()->create(['name' => 'Lotus Lamp', 'slug' => 'lotus-lamp', 'category' => 'home-desk-decor', 'price' => 2000, 'purchase_type' => 'buy', 'images' => [], 'is_active' => true]);
        $this->actingAs(User::factory()->create(['email' => 'priya@example.test']))->postJson('/cart', ['slug' => 'lotus-lamp']);
        $this->post('/checkout', ['full_name' => 'Priya Raman', 'phone' => '98765 43210', 'line1' => '12 Lake View Road', 'city' => 'Chennai', 'state' => 'Tamil Nadu', 'postcode' => '600119', 'payment_method' => 'razorpay']);
        $order = Order::query()->sole();
        $this->get(route('checkout.pay', $order));

        return $order->fresh();
    }

    public function test_online_payment_is_recorded_with_method_details(): void
    {
        Mail::fake();
        $this->enableRazorpay();
        $order = $this->razorpayOrder();

        $this->post(route('checkout.verify', $order), ['razorpay_payment_id' => 'pay_1', 'razorpay_order_id' => 'order_T1', 'razorpay_signature' => hash_hmac('sha256', 'order_T1|pay_1', 'test_secret')]);

        $payment = Payment::query()->sole();
        $this->assertSame([2000, 'captured', 'card', 'Visa •••• 1111', 47, $order->id], [$payment->amount, $payment->status, $payment->method, $payment->method_detail, $payment->fee, $payment->order_id]);

        // The webhook for the same payment updates the same record instead of adding another.
        $this->webhook(['event' => 'payment.captured', 'payload' => ['payment' => ['entity' => ['id' => 'pay_1', 'order_id' => 'order_T1', 'amount' => 200000, 'status' => 'captured', 'method' => 'card']]]], 'evt_a')->assertOk();
        $this->assertSame(1, Payment::query()->count());

        $admin = $this->admin();
        $this->actingAs($admin, 'admin')->get('/admin/payments')->assertOk()->assertSee('pay_1')->assertSee('Visa •••• 1111')->assertSee('₹2,000')->assertSee('Order '.$order->number);
        $this->get("/admin/payments/{$payment->id}")->assertOk()->assertSee('Razorpay fee')->assertSee('dashboard.razorpay.com/app/payments/pay_1', false);
        $this->get("/admin/orders/{$order->id}")->assertSee('Payments')->assertSee(route('admin.payments.show', $payment), false);
        $this->get('/admin/payments?q=priya@example.test')->assertSee('pay_1');
        $this->get('/admin/payments?status=failed')->assertDontSee('pay_1');
    }

    public function test_failed_attempts_and_refunds_are_tracked(): void
    {
        Mail::fake();
        $this->enableRazorpay();
        $order = $this->razorpayOrder();

        $this->webhook(['event' => 'payment.failed', 'payload' => ['payment' => ['entity' => ['id' => 'pay_0', 'order_id' => 'order_T1', 'amount' => 200000, 'status' => 'failed', 'method' => 'upi', 'vpa' => 'priya@okbank', 'error_description' => 'Payment was declined by the bank']]]], 'evt_f')->assertOk();
        $failed = Payment::query()->where('razorpay_payment_id', 'pay_0')->sole();
        $this->assertSame(['failed', 'UPI: priya@okbank', 'Payment was declined by the bank'], [$failed->status, $failed->method_detail, $failed->error_description]);

        $this->webhook(['event' => 'payment.captured', 'payload' => ['payment' => ['entity' => ['id' => 'pay_1', 'order_id' => 'order_T1', 'amount' => 200000, 'status' => 'captured', 'method' => 'card']]]], 'evt_c');
        Http::fake(['api.razorpay.com/v1/payments/pay_1/refund' => Http::response(['id' => 'rfnd_9'])]);
        $this->actingAs($this->admin(), 'admin')->post("/admin/orders/{$order->id}/refund")->assertRedirect();

        $paid = Payment::query()->where('razorpay_payment_id', 'pay_1')->sole();
        $this->assertSame(['refunded', 'rfnd_9', 2000], [$paid->status, $paid->refund_id, $paid->refunded_amount]);
        $this->get('/admin/payments')->assertSee('Payment was declined')->assertDontSeeText('xx')->assertSee('Refunded');
    }

    public function test_cash_on_delivery_is_recorded_when_marked_paid(): void
    {
        $order = Order::query()->create([
            'status' => 'shipped', 'payment_method' => 'cod', 'subtotal' => 900, 'total' => 900,
            'customer_name' => 'Ravi', 'customer_email' => 'ravi@example.test', 'customer_phone' => '9000000000', 'shipping_address' => ['line1' => 'x', 'city' => 'Chennai', 'state' => 'TN', 'postcode' => '600119'],
        ]);
        $admin = $this->admin();
        $this->actingAs($admin, 'admin')->put("/admin/orders/{$order->id}", ['status' => 'delivered', 'payment_status' => 'paid'])->assertRedirect();
        $this->put("/admin/orders/{$order->id}", ['status' => 'delivered', 'payment_status' => 'paid'])->assertRedirect(); // saving again does not duplicate

        $payment = Payment::query()->sole();
        $this->assertSame(['cash', 'cash', 900, 'captured'], [$payment->provider, $payment->method, $payment->amount, $payment->status]);
        $this->get('/admin/payments')->assertSee('Cash on delivery');
    }

    public function test_admin_creates_shares_and_tracks_a_payment_link(): void
    {
        $this->enableRazorpay();
        $enquiry = Enquiry::query()->create(['name' => 'Ravi Kumar', 'email' => 'ravi@example.test', 'phone' => '98765 43210', 'subject' => 'Custom Manufacturing', 'message' => 'Need 50 enclosures.', 'status' => 'new']);
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')->get("/admin/enquiries/{$enquiry->id}")->assertSee('Create payment link');
        $this->get("/admin/payment-links/create?enquiry={$enquiry->id}")->assertOk()->assertSee('Ravi Kumar')->assertSee('ravi@example.test');

        Http::fake(['api.razorpay.com/v1/payment_links' => Http::response(['id' => 'plink_1', 'short_url' => 'https://rzp.io/i/abc123', 'status' => 'created'])]);
        $this->post('/admin/payment-links', [
            'customer_name' => 'Ravi Kumar', 'customer_phone' => '98765 43210', 'customer_email' => 'ravi@example.test', 'amount' => 12500,
            'description' => '50 enclosures — 50% advance', 'expires_in_days' => 7, 'notify_sms' => 1, 'notify_email' => 1, 'enquiry_id' => $enquiry->id,
        ])->assertRedirect('/admin/payment-links');

        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/payment_links') && $r['amount'] === 1250000 && $r['customer']['contact'] === '+919876543210' && $r['notify']['sms'] === true && $r['reference_id'] === 'PL-00001');
        $link = PaymentLink::query()->sole();
        $this->assertSame(['plink_1', 'https://rzp.io/i/abc123', 'created', $enquiry->id], [$link->razorpay_link_id, $link->short_url, $link->status, $link->enquiry_id]);
        $this->get('/admin/payment-links')->assertSee('PL-00001')->assertSee('https://rzp.io/i/abc123', false)->assertSee('Awaiting payment')->assertSee('wa.me/919876543210', false);

        // Paid: the webhook marks the link paid and records the payment against it.
        $this->webhook(['event' => 'payment_link.paid', 'payload' => [
            'payment_link' => ['entity' => ['id' => 'plink_1', 'status' => 'paid', 'amount_paid' => 1250000]],
            'payment' => ['entity' => ['id' => 'pay_L1', 'amount' => 1250000, 'status' => 'captured', 'method' => 'upi', 'vpa' => 'ravi@okicici']],
        ]], 'evt_l')->assertOk();

        $this->assertSame('paid', $link->fresh()->status);
        $payment = Payment::query()->sole();
        $this->assertSame([$link->id, 12500, 'Ravi Kumar'], [$payment->payment_link_id, $payment->amount, $payment->customer_name]);
        $this->get('/admin/payments')->assertSee('50 enclosures — 50% advance')->assertSee('UPI: ravi@okicici');
    }

    public function test_payment_link_status_check_and_cancel(): void
    {
        $this->enableRazorpay();
        $admin = $this->admin();
        $open = PaymentLink::query()->create(['razorpay_link_id' => 'plink_open', 'short_url' => 'https://rzp.io/i/o', 'amount' => 500, 'description' => 'Sample print', 'customer_name' => 'Asha', 'status' => 'created']);
        $paid = PaymentLink::query()->create(['razorpay_link_id' => 'plink_paid', 'short_url' => 'https://rzp.io/i/p', 'amount' => 800, 'description' => 'Trophy', 'customer_name' => 'Ravi', 'status' => 'created']);

        Http::fake([
            'api.razorpay.com/v1/payment_links/plink_paid' => Http::response(['id' => 'plink_paid', 'status' => 'paid', 'payments' => [['payment_id' => 'pay_P', 'amount' => 80000, 'status' => 'captured']]]),
            'api.razorpay.com/v1/payments/pay_P' => Http::response(['id' => 'pay_P', 'amount' => 80000, 'status' => 'captured', 'method' => 'netbanking', 'bank' => 'HDFC']),
            'api.razorpay.com/v1/payment_links/plink_open/cancel' => Http::response(['id' => 'plink_open', 'status' => 'cancelled']),
        ]);

        $this->actingAs($admin, 'admin')->post("/admin/payment-links/{$paid->id}/refresh")->assertSessionHas('status');
        $this->assertSame('paid', $paid->fresh()->status);
        $this->assertSame(['HDFC', $paid->id], [Payment::query()->sole()->method_detail, Payment::query()->sole()->payment_link_id]);

        $this->post("/admin/payment-links/{$open->id}/cancel")->assertSessionHas('status');
        $this->assertSame('cancelled', $open->fresh()->status);
        $this->post("/admin/payment-links/{$paid->id}/cancel")->assertSessionHas('error');
    }

    public function test_payment_links_are_hidden_unless_switched_on(): void
    {
        config(['artform.features.payment_links' => false]);
        $enquiry = Enquiry::query()->create(['name' => 'Ravi', 'email' => 'ravi@example.test', 'subject' => 'Other', 'message' => 'Hello there.', 'status' => 'new']);
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')->get('/admin/payments')->assertOk()->assertDontSee('Payment links')->assertDontSee('New payment link');
        $this->get("/admin/enquiries/{$enquiry->id}")->assertDontSee('Create payment link');
        $this->get('/admin/payment-links')->assertNotFound();
        $this->get('/admin/payment-links/create')->assertNotFound();
        $this->post('/admin/payment-links', ['customer_name' => 'Asha', 'amount' => 500, 'description' => 'Sample'])->assertNotFound();
    }

    public function test_payment_links_need_razorpay_keys_and_admins_only(): void
    {
        $this->get('/admin/payments')->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->create())->get('/admin/payment-links')->assertRedirect('/admin/login');

        $this->actingAs($this->admin(), 'admin')->get('/admin/payment-links')->assertOk()->assertSee('Razorpay is not connected yet');
        $this->post('/admin/payment-links', ['customer_name' => 'Asha', 'amount' => 500, 'description' => 'Sample'])->assertSessionHas('error');
        $this->assertDatabaseCount('payment_links', 0);
    }
}
