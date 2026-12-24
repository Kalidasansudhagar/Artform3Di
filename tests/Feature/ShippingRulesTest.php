<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\ShippingRule;
use App\Models\User;
use App\Support\Shipping\ShippingDestination;
use App\Support\Shipping\ShippingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ShippingRulesTest extends TestCase
{
    use RefreshDatabase;

    private function rule(array $attributes): ShippingRule
    {
        return ShippingRule::query()->create($attributes + ['region' => $attributes['name'], 'status' => 'active', 'free_shipping_threshold' => null, 'notes' => null]);
    }

    /** The rule list from the document's worked examples (plus a Rest of India catch-all). */
    private function documentRules(): void
    {
        $this->rule(['name' => 'Special PIN', 'rule_type' => 'pincode_prefix', 'rule_value' => '7, 8', 'shipping_charge' => 320, 'priority' => 1, 'status' => 'inactive']);
        $this->rule(['name' => 'Chennai', 'rule_type' => 'city', 'rule_value' => 'Chennai, Madras', 'shipping_charge' => 86, 'priority' => 1]);
        $this->rule(['name' => 'Mumbai', 'rule_type' => 'city', 'rule_value' => 'Mumbai, Bombay, Mumbai City, Mumbai Suburban', 'shipping_charge' => 180, 'priority' => 2]);
        $this->rule(['name' => 'Tamil Nadu', 'rule_type' => 'state', 'rule_value' => 'Tamil Nadu', 'shipping_charge' => 130, 'priority' => 3, 'status' => 'inactive']);
        $this->rule(['name' => 'Kolkata', 'rule_type' => 'city', 'rule_value' => 'Kolkata, Calcutta', 'shipping_charge' => 183, 'priority' => 3]);
        $this->rule(['name' => 'South Zone', 'rule_type' => 'state', 'rule_value' => null, 'shipping_charge' => 146, 'priority' => 4, 'status' => 'inactive']);
        $this->rule(['name' => 'Rest of Tamil Nadu', 'rule_type' => 'state', 'rule_value' => 'Tamil Nadu', 'shipping_charge' => 128, 'priority' => 4]);
        $this->rule(['name' => 'Rest of India', 'rule_type' => 'country', 'rule_value' => 'IN', 'shipping_charge' => 250, 'priority' => 99]);
    }

    private function quote(string $pin, string $city, string $state, int $amount = 1000)
    {
        $service = app(ShippingService::class);
        $service->refresh();

        return $service->quote($amount, ShippingDestination::fromArray(['postcode' => $pin, 'city' => $city, 'state' => $state]));
    }

    public function test_document_worked_examples(): void
    {
        $this->documentRules();

        $this->assertSame([86, 'Chennai'], [$this->quote('600042', 'Chennai', 'Tamil Nadu')->amount(), $this->quote('600042', 'Chennai', 'Tamil Nadu')->region]);
        $this->assertSame(128, $this->quote('641001', 'Coimbatore', 'Tamil Nadu')->amount());
        $this->assertSame(180, $this->quote('400001', 'mumbai', 'Maharashtra')->amount()); // capitals ignored
        $this->assertSame([250, 'Rest of India'], [$this->quote('411001', 'Pune', 'Maharashtra')->amount(), $this->quote('411001', 'Pune', 'Maharashtra')->ruleName]);
        $this->assertSame(183, $this->quote('700001', 'Kolkata', 'West Bengal')->amount()); // Special PIN inactive
        $this->assertSame(128, $this->quote('600042', 'Chennai City', 'Tamil Nadu')->amount()); // exact spelling only
        $this->assertSame(86, $this->quote('600 042', '  CHENNAI  ', 'Tamil Nadu')->amount()); // cleaned

        ShippingRule::query()->where('name', 'Special PIN')->update(['status' => 'active']);
        $this->assertSame(320, $this->quote('700001', 'Kolkata', 'West Bengal')->amount()); // priority 1 wins
        $this->assertStringContainsString('starts with 7', $this->quote('700001', 'Kolkata', 'West Bengal')->reason);
    }

    public function test_pin_ranges_thresholds_default_fee_and_free_switch(): void
    {
        config(['artform.shop.shipping_fee' => 99, 'artform.shop.free_shipping_above' => 5000]);
        $this->rule(['name' => 'Chennai PINs', 'rule_type' => 'pincode', 'rule_value' => '600001-600130, 603103', 'shipping_charge' => 60, 'free_shipping_threshold' => 1000, 'priority' => 1]);

        $this->assertSame(60, $this->quote('600130', '', 'Tamil Nadu', 500)->amount()); // range end included
        $this->assertSame(60, $this->quote('603103', '', '', 500)->amount());
        $this->assertStringContainsString('in range 600001-600130', $this->quote('600042', '', '', 500)->reason);
        $this->assertSame(0, $this->quote('600042', '', '', 1000)->amount()); // at the threshold = free
        $this->assertSame(99, $this->quote('600131', '', '', 500)->amount()); // no match → default fee
        $this->assertSame('Standard', $this->quote('600131', '', '', 500)->region);
        $this->assertSame(0, $this->quote('600131', '', '', 5000)->amount()); // default free threshold
        $this->assertSame(99, $this->quote('60001', '', '', 500)->amount()); // invalid PIN never matches a PIN rule
        $this->assertSame(99, $this->quote('', '', '', 500)->amount()); // no address yet

        config(['artform.shop.free_shipping_on' => '0']);
        $this->assertSame(60, $this->quote('600042', '', '', 2000)->amount());
        $this->assertSame(99, $this->quote('600131', '', '', 9000)->amount());
    }

    public function test_admin_validation_toggle_test_box_and_delete(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin, 'admin');
        $valid = ['name' => 'Chennai', 'region' => 'Chennai', 'rule_type' => 'city', 'rule_value' => " Chennai,\nmadras, CHENNAI ,", 'shipping_charge' => 86, 'priority' => 1, 'status' => 'active'];

        $this->post(route('admin.shipping-rules.store'), $valid)->assertRedirect(route('admin.shipping-rules.index'));
        $this->assertSame('Chennai, madras', ShippingRule::query()->sole()->rule_value); // trimmed, duplicates removed

        $this->post(route('admin.shipping-rules.store'), ['rule_value' => ''] + $valid)->assertSessionHasErrors('rule_value'); // active needs values
        $this->post(route('admin.shipping-rules.store'), ['rule_type' => 'pincode_prefix', 'rule_value' => '0, 12a'] + $valid)->assertSessionHasErrors('rule_value');
        $this->post(route('admin.shipping-rules.store'), ['rule_type' => 'pincode', 'rule_value' => '600130-600001'] + $valid)->assertSessionHasErrors('rule_value');
        $this->post(route('admin.shipping-rules.store'), ['rule_type' => 'state', 'rule_value' => 'Tamilnadu'] + $valid)->assertSessionHasErrors('rule_value');
        $this->post(route('admin.shipping-rules.store'), ['rule_type' => 'country', 'rule_value' => 'IND'] + $valid)->assertSessionHasErrors('rule_value');
        $this->post(route('admin.shipping-rules.store'), ['shipping_charge' => 200000, 'priority' => 0] + $valid)->assertSessionHasErrors(['shipping_charge', 'priority']);

        // State values are saved in the checkout spelling; an empty rule can be saved inactive but not enabled.
        $this->post(route('admin.shipping-rules.store'), ['name' => 'TN', 'region' => 'Tamil Nadu', 'rule_type' => 'state', 'rule_value' => 'tamil nadu', 'status' => 'active'] + $valid)->assertSessionHasNoErrors();
        $this->assertSame('Tamil Nadu', ShippingRule::query()->where('name', 'TN')->value('rule_value'));
        $this->post(route('admin.shipping-rules.store'), ['name' => 'South Zone', 'rule_type' => 'state', 'rule_value' => '', 'status' => 'inactive'] + $valid)->assertSessionHasNoErrors();
        $south = ShippingRule::query()->where('name', 'South Zone')->sole();
        $this->post(route('admin.shipping-rules.toggle', $south))->assertSessionHas('error');
        $this->assertSame('inactive', $south->fresh()->status);

        $this->get(route('admin.shipping-rules.index'))->assertOk()->assertSee('No values yet — matches nothing')->assertSee('Test an address');
        $this->get(route('admin.shipping-rules.create'))->assertOk()->assertSee('value="2"', false); // highest priority (1) + 1
        $this->get(route('admin.shipping-rules.index', ['test_pincode' => '600042', 'test_city' => 'Madras', 'test_state' => 'Tamil Nadu', 'test_amount' => 500]))
            ->assertSee('₹86')->assertSee('City match (madras)');

        $chennai = ShippingRule::query()->where('name', 'Chennai')->sole();
        $this->post(route('admin.shipping-rules.toggle', $chennai));
        $this->assertSame('inactive', $chennai->fresh()->status);
        $this->delete(route('admin.shipping-rules.destroy', $chennai))->assertRedirect();
        $this->assertModelMissing($chennai);

        // Customers cannot reach the admin pages.
        $this->post('/admin/logout');
        $status = $this->actingAs(User::factory()->create())->get(route('admin.shipping-rules.index'))->status();
        $this->assertContains($status, [302, 403]);
    }

    public function test_checkout_quotes_live_and_saves_the_snapshot_on_the_order(): void
    {
        Mail::fake();
        config(['artform.shop.shipping_fee' => 99]);
        Product::query()->create(['name' => 'Lotus Lamp', 'slug' => 'lotus-lamp', 'category' => 'home-desk-decor', 'price' => 2500, 'images' => [], 'is_active' => true]);
        $chennai = $this->rule(['name' => 'Chennai', 'region' => 'Chennai', 'rule_type' => 'city', 'rule_value' => 'Chennai, Madras', 'shipping_charge' => 86, 'priority' => 1]);
        $this->rule(['name' => 'Rest of India', 'rule_type' => 'country', 'rule_value' => 'IN', 'shipping_charge' => 250, 'priority' => 99]);

        $this->actingAs(User::factory()->create());
        $this->postJson('/cart', ['slug' => 'lotus-lamp'])->assertOk();
        $this->get('/cart')->assertSee('Calculated at checkout');

        $this->postJson(route('checkout.quote'), ['postcode' => '600042', 'city' => 'Chennai', 'state' => 'Tamil Nadu'])
            ->assertOk()->assertJson(['charge' => 86, 'region' => 'Chennai', 'total' => 2586]);
        $this->postJson(route('checkout.quote'), ['postcode' => '411001', 'city' => 'Pune', 'state' => 'Maharashtra'])->assertJson(['charge' => 250]);

        // A shipping amount sent from the browser is ignored; the server prices the address again.
        $this->post('/checkout', [
            'full_name' => 'Priya', 'phone' => '98765 43210', 'line1' => '12 Road', 'city' => 'madras', 'state' => 'tamil nadu', 'postcode' => '600 042',
            'payment_method' => 'cod', 'shipping' => 0, 'total' => 1,
        ])->assertRedirect();

        $order = Order::query()->sole();
        $this->assertSame([86, 2586, $chennai->id, 'Chennai', 'Chennai', '600042', 'City match (Madras)', 'Tamil Nadu'],
            [$order->shipping, $order->total, $order->shipping_rule_id, $order->shipping_rule_name, $order->shipping_region, $order->shipping_pincode, $order->shipping_match_reason, $order->shipping_address['state']]);

        // Editing or deleting the rule never changes the order.
        $chennai->update(['shipping_charge' => 500]);
        $chennai->delete();
        $order->refresh();
        $this->assertSame([86, null, 'Chennai'], [$order->shipping, $order->shipping_rule_id, $order->shipping_rule_name]);

        // States must come from the list.
        $this->postJson('/cart', ['slug' => 'lotus-lamp']);
        $this->post('/checkout', ['full_name' => 'Priya', 'phone' => '98765 43210', 'line1' => '12 Road', 'city' => 'Chennai', 'state' => 'Tamilnadu', 'postcode' => '600042', 'payment_method' => 'cod'])
            ->assertSessionHasErrors('state');
    }
}
