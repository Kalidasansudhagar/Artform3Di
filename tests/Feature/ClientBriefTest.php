<?php

namespace Tests\Feature;

use App\Mail\SiteMail;
use App\Models\Category;
use App\Models\Enquiry;
use App\Models\Order;
use App\Models\Product;
use App\Models\Project;
use App\Models\User;
use App\Support\Cart;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * The December 2026 client brief: structure, SEO, hybrid shop (variants, quotes,
 * shipping, Razorpay, cancellations/refunds), enquiries with files, and admin.
 */
class ClientBriefTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        return $admin;
    }

    private function product(array $attributes = []): Product
    {
        return Product::query()->create($attributes + [
            'name' => 'Lotus Lamp', 'slug' => 'lotus-lamp', 'category' => 'home-desk-decor', 'price' => 2000,
            'purchase_type' => 'buy', 'images' => [], 'is_active' => true,
        ]);
    }

    private function address(array $overrides = []): array
    {
        return $overrides + ['full_name' => 'Priya Raman', 'phone' => '98765 43210', 'line1' => '12 Lake View Road', 'city' => 'Chennai', 'state' => 'Tamil Nadu', 'postcode' => '600119'];
    }

    private function enableRazorpay(): void
    {
        config(['services.razorpay' => ['key_id' => 'rzp_test_key', 'key_secret' => 'test_secret', 'webhook_secret' => 'hook_secret']]);
    }

    /** Places a Razorpay order for one lamp and returns it. */
    private function razorpayOrder(User $customer): Order
    {
        $this->enableRazorpay();
        Http::fake(['api.razorpay.com/v1/orders' => Http::response(['id' => 'order_TEST123'])]);
        $this->product();
        $this->actingAs($customer)->postJson('/cart', ['slug' => 'lotus-lamp'])->assertOk();
        $order = null;
        $this->post('/checkout', $this->address() + ['payment_method' => 'razorpay'])->assertRedirect();
        $order = Order::query()->latest('id')->first();
        $this->get(route('checkout.pay', $order))->assertOk()->assertSee('order_TEST123')->assertSee('checkout.razorpay.com', false);

        return $order->fresh();
    }

    // ---------------------------------------------------------------- Structure

    public function test_new_pages_render_and_drone_page_is_gone(): void
    {
        foreach (['/', '/services', '/services/3d-printing', '/services/cad-cam-designing', '/services/corporate-gifting', '/projects', '/facility',
            '/quality-materials', '/corporate-bulk-orders', '/about', '/contact', '/shop', '/shop/collection/utility-products',
            '/privacy-policy', '/terms-and-conditions', '/shipping-delivery-policy', '/cancellation-refund-policy'] as $url) {
            $this->get($url)->assertOk();
        }

        $this->get('/drones')->assertRedirect('/shop/collection/engineering-functional-parts');
        $this->get('/3d-printing')->assertRedirect('/services');
        $this->get('/services/unknown')->assertNotFound();
        $this->get('/shop/collection/unknown')->assertNotFound();
        $this->get('/')->assertDontSee('route(\'drones\')', false)->assertDontSee('>Drones<', false);
    }

    public function test_navigation_footer_and_business_details(): void
    {
        $this->get('/about')
            ->assertSeeInOrder(['Home', 'Services', 'Shop', 'Projects', 'About Us', 'Contact Us', 'Get a Quote'])
            ->assertSee('CAD/CAM Designing')->assertSee('Corporate Gifts &amp; Mementos', false)
            ->assertSee('artform3di@gmail.com')->assertSee('https://www.instagram.com/artform3di/', false)
            ->assertSee('Anitha Vignesh – Managed by Vignesh P.')
            ->assertSee('Privacy Policy')->assertSee('Terms &amp; Conditions', false)->assertSee('Shipping &amp; Delivery Policy', false)->assertSee('Cancellation &amp; Refund Policy', false)
            ->assertSee('Chat with us on WhatsApp');
    }

    public function test_homepage_has_the_seven_sections(): void
    {
        $this->get('/')->assertOk()->assertSeeInOrder([
            'Where Design', 'Explore Our Services', 'Explore Products',
            'Our Core Services', 'Featured Creations &amp; Projects', 'Manufacturing Capabilities',
            'Curated', 'Why Choose Us', 'How It Works', 'Contact &amp; Get a Quote',
        ], false)->assertSee('15+')->assertSee('Sculptures &amp; Statues', false)->assertSee('Utility Products');
    }

    public function test_capability_figures_come_from_settings(): void
    {
        $this->actingAs($this->admin(), 'admin')->put('/admin/settings', ['capability_machines' => '18', 'shop_cod_enabled' => 1])->assertSessionHasNoErrors();
        $this->get('/')->assertSee('18')->assertDontSee('15+');
        $this->get('/facility')->assertSee('18');
    }

    // ---------------------------------------------------------------- SEO

    public function test_seo_titles_canonical_schema_and_sitemap(): void
    {
        $this->product();
        $titles = [
            '/' => 'Artform 3Di – 3D Printing &amp; Custom Manufacturing Chennai',
            '/services' => '3D Printing &amp; Product Development Services in Chennai',
            '/services/cad-cam-designing' => 'CAD/CAM Designing &amp; SolidWorks Modelling Chennai',
            '/services/rapid-prototyping' => 'Rapid Prototyping Services in Chennai',
            '/shop' => 'Buy 3D Printed Products Online in India – Artform 3Di',
            '/projects' => '3D Printing Projects &amp; Case Studies – Artform 3Di',
            '/about' => 'About Artform 3Di – 3D Printing &amp; Manufacturing',
            '/contact' => 'Contact Artform 3Di – Chennai',
        ];
        foreach ($titles as $url => $title) {
            $this->get($url)->assertSee("<title>{$title}", false)->assertSee('<link rel="canonical" href="'.url($url === '/' ? '' : $url).'">', false);
        }

        $this->get('/')->assertSee('"@type":"LocalBusiness"', false)->assertSee('"postalCode":"600119"', false);
        $this->get('/shop/lotus-lamp')->assertSee('"@type":"Product"', false)->assertSee('"priceCurrency":"INR"', false)->assertSee('"@type":"BreadcrumbList"', false);
        $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml')
            ->assertSee(url('/shop/lotus-lamp'), false)->assertSee(url('/services/reverse-engineering'), false)->assertSee(url('/shop/collection/utility-products'), false);
        $this->get('/cart')->assertSee('<meta name="robots" content="noindex">', false);

        $this->actingAs($this->admin(), 'admin')->put('/admin/settings', ['seo_gsc_verification' => 'abc123'])->assertSessionHasNoErrors();
        $this->get('/')->assertSee('<meta name="google-site-verification" content="abc123">', false);
    }

    // ---------------------------------------------------------------- Shop

    public function test_variants_change_price_and_are_kept_on_the_order(): void
    {
        $this->product(['options' => [['name' => 'Size', 'values' => [['label' => 'Small', 'price' => 0], ['label' => 'Large', 'price' => 500]]]]]);

        $this->get('/shop/lotus-lamp')->assertSee('Size')->assertSee('+₹500');
        $this->postJson('/cart', ['slug' => 'lotus-lamp'])->assertUnprocessable()->assertJsonValidationErrors('options');
        $this->postJson('/cart', ['slug' => 'lotus-lamp', 'options' => ['Size' => 'Huge']])->assertUnprocessable();
        $this->postJson('/cart', ['slug' => 'lotus-lamp', 'options' => ['Size' => 'Large'], 'quantity' => 2])->assertOk()->assertJson(['count' => 2]);
        $this->postJson('/cart', ['slug' => 'lotus-lamp', 'options' => ['Size' => 'Small']])->assertOk()->assertJson(['count' => 3]);

        $this->get('/cart')->assertSee('Size: Large')->assertSee('Size: Small')->assertSee('₹7,000'); // 2 × 2,500 + 2,000

        Mail::fake();
        $this->actingAs(User::factory()->create())->post('/checkout', $this->address() + ['payment_method' => 'cod']);
        $order = Order::query()->sole();
        $this->assertSame(7000, $order->subtotal);
        $this->assertSame(['Size' => 'Large'], $order->items->firstWhere('unit_price', 2500)->options);
    }

    public function test_quote_products_use_the_enquiry_flow(): void
    {
        $this->product(['slug' => 'custom-bracket', 'name' => 'Custom Bracket', 'purchase_type' => 'quote', 'price' => 800]);

        $this->get('/shop/custom-bracket')->assertSee('From ₹800')->assertSee('Enquire for Customisation')->assertDontSee('Add to Cart');
        $this->postJson('/cart', ['slug' => 'custom-bracket'])->assertUnprocessable();
        $this->get('/contact?product=custom-bracket&type=Product%20Customisation')->assertSee('Enquiring about')->assertSee('Custom Bracket');
    }

    public function test_shipping_fee_and_free_shipping_threshold(): void
    {
        $this->actingAs($this->admin(), 'admin')->put('/admin/settings', ['shop_shipping_fee' => 150, 'shop_free_shipping_above' => 5000, 'shop_cod_enabled' => 1, 'shop_free_shipping_on' => 1, 'shop_delivery_estimate' => 'Dispatched in 5–7 working days'])->assertSessionHasNoErrors();
        $this->product();
        $customer = User::factory()->create();
        Mail::fake();

        $this->actingAs($customer)->postJson('/cart', ['slug' => 'lotus-lamp']);
        $this->get('/checkout')->assertSee('₹150')->assertSee('₹2,150')->assertSee('Dispatched in 5–7 working days');
        $this->post('/checkout', $this->address() + ['payment_method' => 'cod']);
        $this->assertSame(2150, Order::query()->sole()->total);

        $this->postJson('/cart', ['slug' => 'lotus-lamp', 'quantity' => 3]);
        $this->get('/cart')->assertSee('Free')->assertSee('₹6,000');
    }

    public function test_cash_on_delivery_order_sends_confirmation_and_alert(): void
    {
        Mail::fake();
        $this->product();
        $this->actingAs(User::factory()->create(['email' => 'priya@example.test']))->postJson('/cart', ['slug' => 'lotus-lamp']);
        $this->post('/checkout', $this->address() + ['payment_method' => 'cod'])->assertRedirect();

        Mail::assertSent(SiteMail::class, fn ($m) => $m->template === 'order-placed' && $m->hasTo('priya@example.test'));
        Mail::assertSent(SiteMail::class, fn ($m) => $m->template === 'order-alert' && $m->hasTo('artform3di@gmail.com'));
    }

    // ---------------------------------------------------------------- Razorpay

    public function test_razorpay_success_with_server_side_signature_check(): void
    {
        Mail::fake();
        $customer = User::factory()->create();
        $order = $this->razorpayOrder($customer);
        $this->assertSame('unpaid', $order->payment_status);
        $this->assertSame('order_TEST123', $order->razorpay_order_id);
        Mail::assertNothingSent();

        // Tampered signature is rejected.
        $this->post(route('checkout.verify', $order), ['razorpay_payment_id' => 'pay_1', 'razorpay_order_id' => 'order_TEST123', 'razorpay_signature' => 'forged'])
            ->assertRedirect(route('account.orders.show', $order));
        $this->assertSame('failed', $order->fresh()->payment_status);

        $signature = hash_hmac('sha256', 'order_TEST123|pay_1', 'test_secret');
        $this->post(route('checkout.verify', $order), ['razorpay_payment_id' => 'pay_1', 'razorpay_order_id' => 'order_TEST123', 'razorpay_signature' => $signature])
            ->assertRedirect(route('account.orders.show', $order));

        $order->refresh();
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame('confirmed', $order->status);
        $this->assertSame('pay_1', $order->razorpay_payment_id);
        Mail::assertSent(SiteMail::class, fn ($m) => $m->template === 'order-placed');
        $this->get(route('account.orders.show', $order))->assertSee('Paid');
    }

    public function test_razorpay_failure_and_cancel_leave_the_order_payable(): void
    {
        $customer = User::factory()->create();
        $order = $this->razorpayOrder($customer);

        $this->post(route('checkout.failed', $order))->assertRedirect(route('account.orders.show', $order));
        $this->assertSame('failed', $order->fresh()->payment_status);
        $this->get(route('account.orders.show', $order))->assertSee('Payment pending')->assertSee(route('checkout.pay', $order), false);

        // Another customer cannot pay or view it.
        $this->actingAs(User::factory()->create())->get(route('checkout.pay', $order))->assertNotFound();
    }

    public function test_webhook_is_verified_idempotent_and_handles_duplicates(): void
    {
        Mail::fake();
        $order = $this->razorpayOrder(User::factory()->create());
        $body = json_encode(['event' => 'payment.captured', 'payload' => ['payment' => ['entity' => ['id' => 'pay_9', 'order_id' => 'order_TEST123']]]]);
        $headers = fn ($secret, $id = 'evt_1') => ['X-Razorpay-Signature' => hash_hmac('sha256', $body, $secret), 'X-Razorpay-Event-Id' => $id, 'CONTENT_TYPE' => 'application/json'];

        $this->call('POST', '/razorpay/webhook', [], [], [], $this->transformHeadersToServerVars($headers('wrong')), $body)->assertStatus(400);
        $this->assertSame('unpaid', $order->fresh()->payment_status);

        $this->call('POST', '/razorpay/webhook', [], [], [], $this->transformHeadersToServerVars($headers('hook_secret')), $body)->assertOk()->assertJson(['status' => 'ok']);
        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertSame('pay_9', $order->fresh()->razorpay_payment_id);

        // Same event delivered again, and a different event for the same payment: no second email.
        $this->call('POST', '/razorpay/webhook', [], [], [], $this->transformHeadersToServerVars($headers('hook_secret')), $body)->assertOk()->assertJson(['status' => 'duplicate']);
        $this->call('POST', '/razorpay/webhook', [], [], [], $this->transformHeadersToServerVars($headers('hook_secret', 'evt_2')), $body)->assertOk();
        Mail::assertSent(SiteMail::class, fn ($m) => $m->template === 'order-placed', 1);

        // The browser callback arriving after the webhook does not double-process either.
        $signature = hash_hmac('sha256', 'order_TEST123|pay_9', 'test_secret');
        $this->post(route('checkout.verify', $order), ['razorpay_payment_id' => 'pay_9', 'razorpay_order_id' => 'order_TEST123', 'razorpay_signature' => $signature]);
        Mail::assertSent(SiteMail::class, fn ($m) => $m->template === 'order-placed', 1);
    }

    public function test_only_offered_payment_methods_are_accepted(): void
    {
        $this->enableRazorpay();
        $this->actingAs($this->admin(), 'admin')->put('/admin/settings', ['shop_cod_enabled' => 0])->assertSessionHasNoErrors();
        $this->product();
        $this->actingAs(User::factory()->create())->postJson('/cart', ['slug' => 'lotus-lamp']);
        $this->get('/checkout')->assertSee('Pay online')->assertDontSee('Cash on delivery');
        $this->post('/checkout', $this->address() + ['payment_method' => 'cod'])->assertSessionHasErrors('payment_method');
    }

    // ---------------------------------------------------------------- Cancellation & refund

    public function test_customer_cancellation_request_and_admin_razorpay_refund(): void
    {
        Mail::fake();
        $customer = User::factory()->create();
        $order = $this->razorpayOrder($customer);
        $order->markPaid('pay_5');

        $this->post(route('account.orders.cancel', $order), ['reason' => 'Ordered the wrong size'])->assertRedirect();
        $this->assertNotNull($order->fresh()->cancel_requested_at);
        Mail::assertSent(SiteMail::class, fn ($m) => $m->template === 'order-cancellation');

        $admin = $this->admin();
        $this->actingAs($admin, 'admin')->get("/admin/orders/{$order->id}")->assertSee('Cancellation requested')->assertSee('Ordered the wrong size')->assertSee('Cancel &amp; refund', false);

        Http::fake(['api.razorpay.com/v1/payments/pay_5/refund' => Http::response(['id' => 'rfnd_1'])]);
        $this->post("/admin/orders/{$order->id}/refund")->assertRedirect();
        $order->refresh();
        $this->assertSame(['refunded', 'cancelled', 'rfnd_1'], [$order->payment_status, $order->status, $order->refund_id]);
        Http::assertSent(fn ($request) => str_contains($request->url(), '/payments/pay_5/refund') && $request['amount'] === 200000);
        Mail::assertSent(SiteMail::class, fn ($m) => $m->template === 'order-status' && $m->hasTo($customer->email));
    }

    public function test_orders_in_production_cannot_be_cancelled_online(): void
    {
        $customer = User::factory()->create();
        $order = Order::query()->create([
            'user_id' => $customer->id, 'status' => 'printing', 'payment_method' => 'cod', 'subtotal' => 100, 'total' => 100,
            'customer_name' => 'Priya', 'customer_email' => $customer->email, 'customer_phone' => '9876543210', 'shipping_address' => $this->address(),
        ]);
        $this->actingAs($customer)->post(route('account.orders.cancel', $order))->assertRedirect();
        $this->assertNull($order->fresh()->cancel_requested_at);
    }

    public function test_admin_status_change_emails_the_customer(): void
    {
        Mail::fake();
        $customer = User::factory()->create();
        $order = Order::query()->create([
            'user_id' => $customer->id, 'status' => 'pending', 'payment_method' => 'cod', 'subtotal' => 100, 'total' => 100,
            'customer_name' => 'Priya', 'customer_email' => $customer->email, 'customer_phone' => '9876543210', 'shipping_address' => $this->address(),
        ]);
        $this->actingAs($this->admin(), 'admin')->put("/admin/orders/{$order->id}", ['status' => 'shipped', 'payment_status' => 'unpaid', 'notify' => 1])->assertRedirect();
        Mail::assertSent(SiteMail::class, fn ($m) => $m->template === 'order-status' && $m->hasTo($customer->email));
    }

    // ---------------------------------------------------------------- Enquiries

    public function test_detailed_enquiry_with_private_file_upload(): void
    {
        Mail::fake();
        Storage::fake('local');
        $product = $this->product();

        $this->post('/enquiries', [
            'name' => 'Ravi Kumar', 'company' => 'Acme Robotics', 'email' => 'ravi@example.test', 'phone' => '+91 90000 00000',
            'subject' => 'Custom Manufacturing', 'message' => 'Need 50 enclosures for a sensor board.', 'quantity' => '50',
            'dimensions' => '120 × 80 × 40 mm', 'material' => 'PETG', 'timeline' => '3 weeks', 'product' => 'lotus-lamp',
            'files' => [UploadedFile::fake()->create('enclosure.step', 300), UploadedFile::fake()->image('sketch.jpg')],
        ], ['Accept' => 'application/json'])->assertOk();

        $enquiry = Enquiry::query()->sole();
        $this->assertSame(['Acme Robotics', '50', $product->id], [$enquiry->company, $enquiry->quantity, $enquiry->product_id]);
        $this->assertCount(2, $enquiry->attachments);
        Storage::disk('local')->assertExists($enquiry->attachments[0]['path']);
        $this->assertStringStartsWith('enquiries/', $enquiry->attachments[0]['path']);

        Mail::assertSent(SiteMail::class, fn ($m) => $m->template === 'enquiry-alert' && $m->hasTo('artform3di@gmail.com'));
        Mail::assertSent(SiteMail::class, fn ($m) => $m->template === 'enquiry-received' && $m->hasTo('ravi@example.test'));

        // Only admins can download the files.
        $this->get("/admin/enquiries/{$enquiry->id}/files/0")->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->create())->get("/admin/enquiries/{$enquiry->id}/files/0")->assertRedirect('/admin/login');
        $admin = $this->admin();
        $this->actingAs($admin, 'admin')->get("/admin/enquiries/{$enquiry->id}")->assertSee('enclosure.step')->assertSee('Acme Robotics')->assertSee('120 × 80 × 40 mm');
        $this->get("/admin/enquiries/{$enquiry->id}/files/0")->assertOk()->assertDownload('enclosure.step');
    }

    public function test_enquiry_rejects_unsafe_files_and_unknown_types(): void
    {
        Storage::fake('local');
        $this->post('/enquiries', [
            'name' => 'Ravi', 'email' => 'ravi@example.test', 'subject' => 'Hacking', 'message' => 'Please see the attached file.',
            'files' => [UploadedFile::fake()->create('virus.exe', 10)],
        ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors(['subject', 'files.0']);
        $this->assertDatabaseCount('enquiries', 0);
    }

    // ---------------------------------------------------------------- Admin

    public function test_admin_manages_categories(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin, 'admin')->get('/admin/categories')->assertOk()->assertSee('Engineering &amp; Functional Parts', false);

        $this->post('/admin/categories', ['name' => 'Educational Models', 'description' => 'Models for schools.', 'is_active' => 1])->assertRedirect('/admin/categories');
        $this->get('/shop')->assertSee('Educational Models');
        $this->get('/shop/collection/educational-models')->assertOk()->assertSee('Models for schools.');

        // Changing the web address keeps products attached; categories with products cannot be deleted.
        $category = Category::query()->where('slug', 'educational-models')->sole();
        $this->product(['category' => 'educational-models']);
        $this->put("/admin/categories/{$category->id}", ['name' => 'Educational Models', 'slug' => 'education', 'is_active' => 1]);
        $this->assertSame('education', Product::query()->sole()->category);
        $this->delete("/admin/categories/{$category->id}")->assertSessionHas('error');
        $this->assertModelExists($category);

        $this->put("/admin/categories/{$category->id}", ['name' => 'Educational Models', 'slug' => 'education', 'is_active' => 0]);
        $this->get('/shop/collection/education')->assertNotFound();
    }

    public function test_admin_product_variants_and_purchase_type(): void
    {
        $this->actingAs($this->admin(), 'admin')->post('/admin/products', [
            'name' => 'Desk Lamp', 'category' => 'home-desk-decor', 'price' => 1800, 'purchase_type' => 'buy', 'is_active' => 1,
            'options' => [['name' => 'Colour', 'values' => "Black\nGold + 250"], ['name' => '', 'values' => 'ignored']],
        ])->assertRedirect('/admin/products');

        $product = Product::query()->sole();
        $this->assertSame([['name' => 'Colour', 'values' => [['label' => 'Black', 'price' => 0], ['label' => 'Gold', 'price' => 250]]]], $product->options);
        $this->get('/shop/desk-lamp')->assertSee('Colour')->assertSee('+₹250')->assertSee('Buy Now');

        $this->put("/admin/products/{$product->id}", ['name' => 'Desk Lamp', 'category' => 'home-desk-decor', 'price' => 1800, 'purchase_type' => 'quote', 'is_active' => 1]);
        $this->get('/shop/desk-lamp')->assertSee('Enquire for Customisation')->assertDontSee('Buy Now');
        $this->post('/admin/products', ['name' => 'Bad', 'category' => 'not-a-category', 'is_active' => 1])->assertSessionHasErrors('category');
    }

    public function test_admin_project_case_study_appears_on_its_page(): void
    {
        $this->actingAs($this->admin(), 'admin')->post('/admin/projects', [
            'title' => 'Sensor Housing', 'category' => 'Rapid Prototyping', 'summary' => 'Enclosure for a sensor board.',
            'requirement' => 'A weatherproof housing.', 'challenge' => 'Tight space for connectors.', 'solution' => 'Two-part design with gasket groove.',
            'material_process' => 'ASA · FDM', 'outcome' => 'Field-tested prototype.', 'is_active' => 1, 'is_featured' => 1,
        ])->assertRedirect();

        $project = Project::query()->sole();
        $this->assertSame('sensor-housing', $project->slug);
        $this->get('/projects/sensor-housing')->assertOk()->assertSeeInOrder(['Customer requirement', 'A weatherproof housing.', 'Design challenge', 'Solution', 'Material / process', 'ASA · FDM', 'Final output']);
        $this->get('/services/rapid-prototyping')->assertSee('Sensor Housing');
        $this->get('/projects')->assertSee('Sensor Housing');
    }

    public function test_policy_pages_are_editable(): void
    {
        $this->get('/privacy-policy')->assertSee('Razorpay')->assertSee('artform3di@gmail.com');
        $this->actingAs($this->admin(), 'admin')->put('/admin/settings', ['policy_privacy' => "## Our promise\n\nWe keep your data safe."])->assertSessionHasNoErrors();
        $this->get('/privacy-policy')->assertSee('<h2>Our promise</h2>', false)->assertSee('We keep your data safe.');
    }

    public function test_cart_keys_reject_tampering(): void
    {
        $this->product();
        $this->postJson('/cart', ['slug' => 'lotus-lamp']);
        $this->patch('/cart/not-a-key', ['quantity' => 5])->assertNotFound();
        $this->assertSame(1, Cart::count());
    }
}
