<?php

namespace Tests\Feature;

use App\Models\Enquiry;
use App\Models\Product;
use App\Models\Project;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $admin = User::factory()->create(['email' => 'admin@example.test', 'password' => 'secret-pass-123']);
        $admin->forceFill(['is_admin' => true])->save();

        return $admin;
    }

    public function test_guests_are_sent_to_the_admin_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/products')->assertRedirect('/admin/login');
        $this->get('/admin/login')->assertOk()->assertSee('Sign in');
    }

    public function test_admin_can_sign_in_and_out(): void
    {
        $this->admin();

        $this->post('/admin/login', ['email' => 'admin@example.test', 'password' => 'secret-pass-123'])->assertRedirect('/admin');
        $this->assertAuthenticated('admin');
        $this->assertGuest('web');
        $this->get('/admin')->assertOk()->assertSee('Sales overview')->assertSee('Recent activity');

        $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->assertGuest('admin');
    }

    public function test_wrong_password_and_non_admins_are_rejected(): void
    {
        $this->admin();
        $this->post('/admin/login', ['email' => 'admin@example.test', 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $customer = User::factory()->create(['password' => 'customer-pass-1']);
        $this->post('/admin/login', ['email' => $customer->email, 'password' => 'customer-pass-1'])->assertSessionHasErrors('email');
        $this->actingAs($customer)->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_every_admin_page_renders(): void
    {
        $admin = $this->admin();
        $product = Product::query()->create(['name' => 'Test Vase', 'slug' => 'test-vase', 'category' => 'home-desk-decor', 'images' => []]);
        $project = Project::query()->create(['title' => 'Bracket', 'category' => 'Automotive', 'summary' => 'Recreated bracket.']);
        $enquiry = Enquiry::query()->create(['name' => 'Asha', 'email' => 'asha@example.test', 'subject' => 'CAD design', 'message' => 'Need a model of a part.']);

        foreach (['/admin', '/admin/enquiries', "/admin/enquiries/{$enquiry->id}", '/admin/products', '/admin/products/create', "/admin/products/{$product->id}/edit",
            '/admin/projects', '/admin/projects/create', "/admin/projects/{$project->id}/edit", '/admin/customers', '/admin/settings', '/admin/profile'] as $url) {
            $this->actingAs($admin, 'admin')->get($url)->assertOk();
        }
    }

    public function test_website_form_creates_an_enquiry_the_admin_can_manage(): void
    {
        $this->postJson('/enquiries', ['name' => 'Ravi', 'email' => 'ravi@example.test', 'phone' => '+91 90000 00000', 'subject' => 'Custom Manufacturing', 'message' => 'Broken plastic clip from my car.'])
            ->assertOk()->assertJson(['ok' => true]);
        $this->postJson('/enquiries', ['name' => '', 'email' => 'bad'])->assertUnprocessable()->assertJsonValidationErrors(['name', 'email', 'subject', 'message']);

        $enquiry = Enquiry::query()->sole();
        $this->assertSame('new', $enquiry->status);

        $admin = $this->admin();
        $this->actingAs($admin, 'admin')->get('/admin/enquiries?q=ravi')->assertSee('Ravi');
        $this->actingAs($admin, 'admin')->get('/admin/customers')->assertSee('ravi@example.test');
        $this->actingAs($admin, 'admin')->put("/admin/enquiries/{$enquiry->id}", ['status' => 'quoted', 'admin_notes' => 'Sent quote.'])->assertRedirect();
        $this->assertSame('quoted', $enquiry->fresh()->status);

        $this->actingAs($admin, 'admin')->delete("/admin/enquiries/{$enquiry->id}")->assertRedirect('/admin/enquiries');
        $this->assertDatabaseCount('enquiries', 0);
    }

    public function test_honeypot_submissions_are_ignored(): void
    {
        $this->postJson('/enquiries', ['website' => 'spam.example', 'name' => 'Bot'])->assertOk();
        $this->assertDatabaseCount('enquiries', 0);
    }

    public function test_admin_can_create_edit_and_delete_a_product_with_images(): void
    {
        Storage::fake('uploads');
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')->post('/admin/products', [
            'name' => 'Desk Organiser',
            'category' => 'home-desk-decor',
            'price' => 1499,
            'is_active' => 1,
            'new_images' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.png')],
        ])->assertRedirect('/admin/products');

        $product = Product::query()->sole();
        $this->assertSame('desk-organiser', $product->slug);
        $this->assertCount(2, $product->images);
        Storage::disk('uploads')->assertExists(substr($product->images[0], strlen('uploads/')));

        $this->get('/shop')->assertSee('Desk Organiser');
        $this->get('/shop/desk-organiser')->assertOk()->assertSee('₹1,499');

        $removed = $product->images[0];
        $this->actingAs($admin, 'admin')->put("/admin/products/{$product->id}", [
            'name' => 'Desk Organiser', 'category' => 'home-desk-decor', 'price' => '', 'is_active' => 0, 'remove_images' => [$removed],
        ])->assertRedirect('/admin/products');
        $product->refresh();
        $this->assertCount(1, $product->images);
        Storage::disk('uploads')->assertMissing(substr($removed, strlen('uploads/')));
        $this->get('/shop/desk-organiser')->assertNotFound();

        $this->actingAs($admin, 'admin')->delete("/admin/products/{$product->id}")->assertRedirect('/admin/products');
        $this->assertDatabaseCount('products', 0);
    }

    public function test_products_can_have_up_to_eight_images(): void
    {
        Storage::fake('uploads');
        $admin = $this->admin();
        $images = fn (int $n) => array_map(fn ($i) => UploadedFile::fake()->image("p{$i}.jpg"), range(1, $n));

        $this->actingAs($admin, 'admin')->post('/admin/products', [
            'name' => 'Desk Organiser', 'category' => 'home-desk-decor', 'price' => 1499, 'is_active' => 1, 'new_images' => $images(5),
        ])->assertRedirect('/admin/products');
        $product = Product::query()->sole();
        $this->assertCount(5, $product->images);

        $this->get("/admin/products/{$product->id}/edit")->assertOk()->assertSee('Up to 8 images')->assertSee('Main');
        $this->get('/shop/desk-organiser')->assertSee('Show image 5');

        // Adding more than the limit keeps the first eight.
        $this->put("/admin/products/{$product->id}", [
            'name' => 'Desk Organiser', 'category' => 'home-desk-decor', 'price' => 1499, 'is_active' => 1, 'new_images' => $images(4),
        ])->assertRedirect('/admin/products');
        $this->assertCount(8, $product->fresh()->images);

        $this->put("/admin/products/{$product->id}", [
            'name' => 'Desk Organiser', 'category' => 'home-desk-decor', 'price' => 1499, 'is_active' => 1, 'new_images' => $images(9),
        ])->assertSessionHasErrors('new_images');
    }

    public function test_admin_can_manage_projects(): void
    {
        Storage::fake('uploads');
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')->post('/admin/projects', ['title' => 'IoT Housing', 'category' => 'Product Development', 'summary' => 'An enclosure for a sensor board.', 'is_active' => 1, 'image' => UploadedFile::fake()->image('p.jpg')])
            ->assertRedirect('/admin/projects');
        $project = Project::query()->sole();
        $this->get('/')->assertSee('IoT Housing');

        $this->actingAs($admin, 'admin')->delete("/admin/projects/{$project->id}")->assertRedirect('/admin/projects');
        $this->assertDatabaseCount('projects', 0);
    }

    public function test_settings_change_the_public_contact_details(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin, 'admin')->put('/admin/settings', [
            'contact_phone' => '+91 99999 11111', 'contact_email' => 'hello@example.test', 'contact_address' => 'Studio address', 'contact_hours' => 'Mon–Sat, 10am–7pm',
            'social_Instagram' => 'https://instagram.com/example',
        ])->assertRedirect();

        $this->assertSame('hello@example.test', Setting::query()->find('contact.email')->value);
        $this->get('/contact')->assertSee('hello@example.test')->assertSee('Mon–Sat, 10am–7pm');

        $this->actingAs($admin, 'admin')->put('/admin/settings', ['contact_email' => 'not-an-email'])->assertSessionHasErrors('contact_email');
    }

    public function test_admin_can_change_their_password(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin, 'admin')->put('/admin/profile', ['name' => 'Owner', 'email' => 'admin@example.test', 'current_password' => 'wrong', 'password' => 'new-password-99', 'password_confirmation' => 'new-password-99'])
            ->assertSessionHasErrors('current_password');
        $this->actingAs($admin, 'admin')->put('/admin/profile', ['name' => 'Owner', 'email' => 'admin@example.test', 'current_password' => 'secret-pass-123', 'password' => 'new-password-99', 'password_confirmation' => 'new-password-99'])
            ->assertSessionHasNoErrors();

        $this->post('/admin/logout');
        $this->post('/admin/login', ['email' => 'admin@example.test', 'password' => 'new-password-99'])->assertRedirect('/admin');
    }
}
