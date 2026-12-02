<?php

namespace Tests\Feature;

use App\Models\Enquiry;
use App\Models\Order;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** Customer side: forgot / reset password, My quotes, order tracking, mobile header. */
class CustomerAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_forgot_and_reset_password(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'priya@example.test']);

        // Same answer for unknown emails (does not reveal accounts).
        $this->postJson('/forgot-password', ['email' => 'nobody@example.test'])->assertOk();
        Notification::assertNothingSent();

        $this->postJson('/forgot-password', ['email' => 'Priya@Example.test'])->assertOk();
        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use (&$token, $user) {
            $token = $notification->token;
            $mail = $notification->toMail($user);

            return $mail->subject === 'Reset your Artform 3Di password' && str_contains($mail->actionUrl, 'email=priya%40example.test');
        });

        $this->get("/reset-password/{$token}?email=priya@example.test")->assertOk()->assertSee('Choose a new')->assertDontSee('Preview');

        $this->postJson('/reset-password', ['token' => 'wrong', 'email' => 'priya@example.test', 'password' => 'newpass99', 'password_confirmation' => 'newpass99'])
            ->assertUnprocessable()->assertJsonValidationErrors('email');

        $this->postJson('/reset-password', ['token' => $token, 'email' => 'priya@example.test', 'password' => 'newpass99', 'password_confirmation' => 'newpass99'])
            ->assertOk()->assertJson(['redirect' => route('login')]);

        $this->postJson('/login', ['email' => 'priya@example.test', 'password' => 'newpass99'])->assertOk();
    }

    public function test_customer_sees_their_quote_requests(): void
    {
        $user = User::factory()->create(['email' => 'ravi@example.test']);
        Enquiry::query()->create(['name' => 'Ravi', 'email' => 'ravi@example.test', 'subject' => 'Corporate Gifting', 'message' => 'Need 40 mementos for an event.', 'status' => 'quoted']);
        Enquiry::query()->create(['name' => 'Other', 'email' => 'other@example.test', 'subject' => 'Prototyping', 'message' => 'Someone else’s request.', 'status' => 'new']);

        $this->actingAs($user)->get('/account')->assertOk()
            ->assertSee('My quotes')->assertSee('Corporate Gifting')->assertSee('Need 40 mementos')->assertSee('Quote sent')
            ->assertDontSee('Someone else');
    }

    public function test_order_page_shows_progress(): void
    {
        $user = User::factory()->create();
        $order = Order::query()->create([
            'user_id' => $user->id, 'status' => 'printing', 'payment_method' => 'cod', 'subtotal' => 100, 'total' => 100,
            'customer_name' => 'Priya', 'customer_email' => $user->email, 'customer_phone' => '9876543210',
            'shipping_address' => ['line1' => '12 Road', 'city' => 'Chennai', 'state' => 'TN', 'postcode' => '600119'],
        ]);

        $this->actingAs($user)->get(route('account.orders.show', $order))
            ->assertSee('Order progress', false)->assertSeeInOrder(['Placed', 'Confirmed', 'Printing', 'Shipped', 'Delivered'])
            ->assertSee('aria-current="step"', false);

        $order->update(['status' => 'cancelled']);
        $this->get(route('account.orders.show', $order))->assertSee('This order was cancelled');
    }

    public function test_admin_and_customer_sign_ins_are_separate(): void
    {
        $admin = User::factory()->create(['email' => 'admin@example.test', 'password' => 'admin-pass-123']);
        $admin->forceFill(['is_admin' => true])->save();
        $customer = User::factory()->create(['name' => 'Priya Raman', 'email' => 'priya@example.test', 'password' => 'customer-pass-1']);

        // Signing in to the admin panel does not sign you in on the website.
        $this->post('/admin/login', ['email' => 'admin@example.test', 'password' => 'admin-pass-123'])->assertRedirect('/admin');
        $this->get('/admin')->assertOk();
        $this->useCustomerSignIn();
        $this->get('/account')->assertRedirect('/login');
        $this->get('/')->assertDontSee('My account —', false)->assertDontSee('aria-label="Quick navigation"', false);

        // The admin account cannot be used on the customer sign-in.
        $this->useCustomerSignIn();
        $this->postJson('/login', ['email' => 'admin@example.test', 'password' => 'admin-pass-123'])->assertUnprocessable();

        // A customer signs in on the website in the same browser; both stay signed in independently.
        $this->postJson('/login', ['email' => 'priya@example.test', 'password' => 'customer-pass-1'])->assertOk();
        $this->get('/')->assertSee('My account — Priya Raman', false);
        $this->useCustomerSignIn();
        $this->get('/admin')->assertOk()->assertSee('admin@example.test');

        // Customer signs out: admin stays signed in. Admin signs out: nothing else changes.
        $this->useCustomerSignIn();
        $this->post('/logout');
        $this->assertGuest('web');
        $this->get('/admin')->assertOk();
        $this->post('/admin/logout');
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    /** A real browser request starts on the customer sign-in; tests share one app between requests, so reset it. */
    private function useCustomerSignIn(): void
    {
        $this->app['auth']->shouldUse('web');
    }

    public function test_account_icon_shows_on_mobile(): void
    {
        $this->actingAs(User::factory()->create())->get('/account')->assertOk();

        // Signed-in visitors get the notifications bell in the header on every screen size.
        $this->get('/')->assertSee('aria-label="Notifications"', false);
    }

    public function test_signed_in_customer_sees_their_initials(): void
    {
        $this->assertSame('PR', (new User(['name' => 'priya raman']))->initials);
        $this->assertSame('AK', (new User(['name' => 'Anitha Vignesh Kumar']))->initials);
        $this->assertSame('P', (new User(['name' => 'Priya']))->initials);

        $this->get('/')->assertDontSee('My account —', false);
        $this->actingAs(User::factory()->create(['name' => 'Priya Raman']))->get('/')
            ->assertSee('aria-label="My account — Priya Raman"', false)
            ->assertSee('>PR</span>', false);
    }

    public function test_mobile_bottom_bar_shows_only_for_signed_in_customers(): void
    {
        $this->get('/shop')->assertDontSee('aria-label="Quick navigation"', false);

        $this->actingAs(User::factory()->create())->get('/shop')
            ->assertSee('aria-label="Quick navigation"', false)
            ->assertSeeInOrder(['data-tab="home"', 'data-tab="shop"', 'data-tab="wishlist"', 'data-tab="cart"', 'data-tab="account"'], false)
            ->assertSee(route('account').'#wishlist', false)
            ->assertSee('has-tabbar', false);
    }

    public function test_customer_gets_in_app_notifications(): void
    {
        \Illuminate\Support\Facades\Mail::fake();
        $customer = User::factory()->create(['email' => 'priya@example.test']);
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $order = Order::query()->create([
            'user_id' => $customer->id, 'status' => 'pending', 'payment_method' => 'cod', 'subtotal' => 100, 'total' => 100,
            'customer_name' => 'Priya', 'customer_email' => $customer->email, 'customer_phone' => '9876543210',
            'shipping_address' => ['line1' => '12 Road', 'city' => 'Chennai', 'state' => 'TN', 'postcode' => '600119'],
        ]);
        $enquiry = Enquiry::query()->create(['name' => 'Priya', 'email' => 'priya@example.test', 'subject' => 'Corporate Gifting', 'message' => 'Need 40 mementos.', 'status' => 'new']);

        // Studio updates the order and the quote request.
        $this->actingAs($admin, 'admin')->put("/admin/orders/{$order->id}", ['status' => 'shipped', 'payment_status' => 'unpaid'])->assertRedirect();
        $this->put("/admin/orders/{$order->id}", ['status' => 'shipped', 'payment_status' => 'unpaid']); // no change → no duplicate
        $this->put("/admin/enquiries/{$enquiry->id}", ['status' => 'quoted'])->assertRedirect();
        $this->assertSame(2, $customer->fresh()->unreadNotifications()->count());

        // Customer sees the bell count, the tab and the messages.
        $this->actingAs($customer);
        $this->get('/')->assertSee('aria-label="Notifications (2 unread)"', false);
        $this->get('/account')->assertSee('Notifications')->assertSee("Order {$order->number} shipped")->assertSee('Quote request: Quote sent');

        // Opening one marks it read and goes to the order.
        $note = $customer->notifications()->where('data->title', "Order {$order->number} shipped")->sole();
        $this->get(route('account.notifications.open', $note->id))->assertRedirect(route('account.orders.show', $order));
        $this->assertSame(1, $customer->fresh()->unreadNotifications()->count());

        $this->post(route('account.notifications.read'))->assertRedirect();
        $this->assertSame(0, $customer->fresh()->unreadNotifications()->count());

        // Customers cannot open someone else's notification; admins get none.
        $other = User::factory()->create();
        $this->actingAs($other)->get(route('account.notifications.open', $note->id))->assertNotFound();
        $this->assertSame(0, $admin->fresh()->notifications()->count());
    }

    public function test_order_and_cancellation_create_notifications(): void
    {
        \Illuminate\Support\Facades\Mail::fake();
        \App\Models\Product::query()->create(['name' => 'Lamp', 'slug' => 'lamp', 'category' => 'home-desk-decor', 'price' => 500, 'purchase_type' => 'buy', 'images' => [], 'is_active' => true]);
        $customer = User::factory()->create();
        $this->actingAs($customer)->postJson('/cart', ['slug' => 'lamp']);
        $this->post('/checkout', ['full_name' => 'Priya', 'phone' => '98765 43210', 'line1' => '12 Road', 'city' => 'Chennai', 'state' => 'TN', 'postcode' => '600119', 'payment_method' => 'cod']);
        $order = Order::query()->sole();
        $this->post(route('account.orders.cancel', $order));

        $titles = $customer->fresh()->notifications()->pluck('data')->pluck('title')->all();
        $this->assertContains("Order {$order->number} placed", $titles);
        $this->assertContains("Cancellation requested — {$order->number}", $titles);
    }
}
