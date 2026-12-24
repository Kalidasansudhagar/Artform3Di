<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AddressBookTest extends TestCase
{
    use RefreshDatabase;

    private function address(array $overrides = []): array
    {
        return $overrides + [
            'full_name' => 'Priya Raman', 'phone' => '98765 43210', 'line1' => '12 Lake View Road', 'line2' => '',
            'city' => 'Chennai', 'state' => 'Tamil Nadu', 'postcode' => '600119',
        ];
    }

    public function test_customer_can_add_edit_set_default_and_delete_addresses(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->post(route('account.addresses.save'), $this->address(['label' => 'Home']))->assertRedirect()->assertSessionHasNoErrors();
        $this->post(route('account.addresses.save'), $this->address(['label' => 'Office', 'line1' => '5 OMR Tech Park', 'city' => 'Sholinganallur']))->assertRedirect();

        $list = $user->fresh()->savedAddresses();
        $this->assertSame(['Home', 'Office'], array_column($list, 'label'));
        $this->assertSame('12 Lake View Road', $user->fresh()->address['line1']); // first stays the default

        $this->get('/account')->assertSee('Home')->assertSee('5 OMR Tech Park')->assertSee('Default')->assertSee('Set as default');

        // Edit the office address.
        $office = $list[1]['id'];
        $this->post(route('account.addresses.save'), $this->address(['label' => 'Office', 'line1' => '7 OMR Tech Park', 'address_id' => $office]))->assertRedirect();
        $this->assertSame('7 OMR Tech Park', $user->fresh()->savedAddresses()[1]['line1']);

        // Make it the default: users.address follows.
        $this->post(route('account.addresses.default', $office))->assertRedirect();
        $this->assertSame([$office, 'Office'], [$user->fresh()->savedAddresses()[0]['id'], $user->fresh()->address['label']]);

        // Delete it: Home is the default again.
        $this->delete(route('account.addresses.delete', $office))->assertRedirect();
        $this->assertSame(['Home'], array_column($user->fresh()->savedAddresses(), 'label'));
        $this->assertSame('12 Lake View Road', $user->fresh()->address['line1']);

        // Validation errors go to the address form.
        $this->post(route('account.addresses.save'), $this->address(['postcode' => '12']))->assertSessionHasErrorsIn('address', 'postcode');
    }

    public function test_limit_unknown_ids_and_other_customers(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        for ($i = 1; $i <= User::MAX_ADDRESSES; $i++) {
            $this->post(route('account.addresses.save'), $this->address(['line1' => "{$i} Main Road"]));
        }
        $this->post(route('account.addresses.save'), $this->address(['line1' => 'One too many']))->assertSessionHas('notice', fn ($m) => str_contains($m, 'up to'));
        $this->assertCount(User::MAX_ADDRESSES, $user->fresh()->savedAddresses());

        // Another customer cannot touch these ids.
        $id = $user->fresh()->savedAddresses()[0]['id'];
        $this->actingAs(User::factory()->create());
        $this->delete(route('account.addresses.delete', $id))->assertNotFound();
        $this->post(route('account.addresses.default', $id))->assertNotFound();
        $this->post(route('account.addresses.save'), $this->address(['address_id' => $id]))->assertNotFound();
        $this->assertCount(User::MAX_ADDRESSES, $user->fresh()->savedAddresses());
    }

    public function test_older_single_address_still_shows_and_checkout_remembers_new_addresses(): void
    {
        Product::query()->create(['name' => 'Lotus Lamp', 'slug' => 'lotus-lamp', 'category' => 'home-desk-decor', 'price' => 2500, 'images' => [], 'is_active' => true]);
        $user = User::factory()->create(['address' => $this->address()]);
        $this->actingAs($user);

        // An account from before saved addresses: its one address is the default.
        $this->assertSame('12 Lake View Road', $user->savedAddresses()[0]['line1']);
        $this->postJson('/cart', ['slug' => 'lotus-lamp', 'quantity' => 1])->assertOk();
        $this->get('/checkout')->assertOk()->assertSee('Saved addresses', false)->assertSee('Deliver to a new address');

        // Ordering to a new address adds it as the default; the old one is kept.
        $this->post('/checkout', $this->address(['line1' => '9 Beach Road', 'city' => 'Puducherry']) + ['payment_method' => 'cod'])->assertRedirect();
        $this->assertSame(['9 Beach Road', '12 Lake View Road'], array_column($user->fresh()->savedAddresses(), 'line1'));

        // Ordering to a saved address again just makes it the default (no duplicate).
        $this->postJson('/cart', ['slug' => 'lotus-lamp', 'quantity' => 1])->assertOk();
        $this->post('/checkout', $this->address(['full_name' => 'priya  raman']) + ['payment_method' => 'cod'])->assertRedirect();
        $this->assertSame(['12 Lake View Road', '9 Beach Road'], array_column($user->fresh()->savedAddresses(), 'line1'));
    }
}
