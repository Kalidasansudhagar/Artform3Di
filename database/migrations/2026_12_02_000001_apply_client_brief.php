<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Client brief (Dec 2026): six shop categories, product variants and quote-only
 * products, case-study projects, detailed enquiries with file uploads, Razorpay
 * payments, shipping, cancellations/refunds, and the approved business details.
 */
return new class extends Migration
{
    /** Old category slug => new category slug. */
    private const CATEGORY_MAP = [
        'hindu-deity-sculptures' => 'sculptures-statues',
        'spiritual-art' => 'sculptures-statues',
        'decorative-sculptures' => 'home-desk-decor',
        'premium-figurines' => 'miniatures-personalised-gifts',
        'custom-3d-creations' => 'miniatures-personalised-gifts',
    ];

    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('image')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('products', function (Blueprint $table) {
            // "buy" = Add to Cart / Buy Now; "quote" = Enquire for Customisation.
            $table->string('purchase_type', 10)->default('buy')->after('price');
            // Variant groups: [{name: "Size", values: [{label: "15 cm", price: 0}, …]}, …]
            $table->json('options')->nullable()->after('purchase_type');
        });

        Schema::table('projects', function (Blueprint $table) {
            $table->string('slug')->nullable()->unique()->after('title');
            $table->text('requirement')->nullable()->after('summary');
            $table->text('challenge')->nullable()->after('requirement');
            $table->text('solution')->nullable()->after('challenge');
            $table->string('material_process')->nullable()->after('solution');
            $table->text('outcome')->nullable()->after('material_process');
            $table->json('gallery')->nullable()->after('image');
            $table->boolean('is_featured')->default(true)->after('is_active');
        });

        Schema::table('enquiries', function (Blueprint $table) {
            $table->string('company')->nullable()->after('phone');
            $table->string('quantity', 60)->nullable()->after('message');
            $table->string('dimensions', 120)->nullable()->after('quantity');
            $table->string('material', 120)->nullable()->after('dimensions');
            $table->string('timeline', 120)->nullable()->after('material');
            $table->foreignId('product_id')->nullable()->after('timeline')->constrained()->nullOnDelete();
            // Private files: [{path, name, size}] on the local (non-public) disk.
            $table->json('attachments')->nullable()->after('product_id');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('payment_status', 20)->default('unpaid')->after('payment_method')->index();
            $table->unsignedInteger('shipping')->default(0)->after('subtotal');
            $table->string('razorpay_order_id')->nullable()->index()->after('admin_notes');
            $table->string('razorpay_payment_id')->nullable()->after('razorpay_order_id');
            $table->string('refund_id')->nullable()->after('razorpay_payment_id');
            $table->timestamp('paid_at')->nullable()->after('refund_id');
            $table->text('cancellation_reason')->nullable()->after('paid_at');
            $table->timestamp('cancel_requested_at')->nullable()->after('cancellation_reason');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->json('options')->nullable()->after('image');
        });

        // Razorpay webhook events already handled (duplicate deliveries are ignored).
        Schema::create('payment_events', function (Blueprint $table) {
            $table->id();
            $table->string('event_id')->unique();
            $table->string('type');
            $table->json('payload');
            $table->timestamps();
        });

        $this->seedContent();
    }

    private function seedContent(): void
    {
        $now = now();
        foreach ([
            ['sculptures-statues', 'Sculptures & Statues', 'Statues, sculptures, deity idols and display pieces, printed in sections where needed and finished by hand.', 'assets/images/collections/sculptures-statues.svg'],
            ['miniatures-personalised-gifts', 'Miniatures & Personalised Gifts', 'Figurines, miniatures, portrait models and name-based keepsakes made from your references.', 'assets/images/collections/miniatures-personalised-gifts.svg'],
            ['home-desk-decor', 'Home & Desk Décor', 'Vases, lamps, desk pieces and decorative forms for the home and workspace.', 'assets/images/collections/home-desk-decor.svg'],
            ['engineering-functional-parts', 'Engineering & Functional Parts', 'Enclosures, brackets, mounts, replacement parts and drone & RC components in engineering materials.', 'assets/images/collections/engineering-functional-parts.svg'],
            ['corporate-gifts-mementos', 'Corporate Gifts & Mementos', 'Branded gifts, awards, event mementos and employee gifts, in small or bulk quantities.', 'assets/images/collections/corporate-gifts-mementos.svg'],
            ['utility-products', 'Utility Products', 'Practical printed products — organisers, holders, hooks and everyday helpers.', 'assets/images/collections/utility-products.svg'],
        ] as $i => [$slug, $name, $description, $image]) {
            DB::table('categories')->insertOrIgnore([
                'slug' => $slug, 'name' => $name, 'description' => $description, 'image' => $image,
                'sort_order' => $i, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        foreach (self::CATEGORY_MAP as $old => $new) {
            DB::table('products')->where('category', $old)->update(['category' => $new]);
        }
        DB::table('products')->where('slug', 'bespoke-portrait-bust')->update(['purchase_type' => 'quote']);
        DB::table('products')->whereNull('price')->update(['purchase_type' => 'quote']);

        // No drone category or page: the drone sample project becomes an engineering one.
        DB::table('projects')->where('title', 'Drone & RC Components')->update([
            'title' => 'Engineering Components',
            'category' => 'Engineering Projects',
            'summary' => 'Brackets, mounts, enclosures and custom components — including drone and RC parts — designed in CAD and printed in engineering materials.',
            'image' => 'assets/images/projects/enclosure.svg',
        ]);
        foreach (DB::table('projects')->whereNull('slug')->get(['id', 'title']) as $project) {
            $slug = Str::slug($project->title) ?: 'project';
            $unique = $slug;
            for ($n = 2; DB::table('projects')->where('slug', $unique)->exists(); $n++) {
                $unique = "{$slug}-{$n}";
            }
            DB::table('projects')->where('id', $project->id)->update(['slug' => $unique]);
        }

        // Approved business details from the brief (only where not already set, except the address wording).
        $settings = [
            'contact.email' => 'artform3di@gmail.com',
            'social.Instagram' => 'https://www.instagram.com/artform3di/',
            'contact.phone' => '+91 63812 98393',
        ];
        foreach ($settings as $key => $value) {
            $current = DB::table('settings')->where('key', $key)->value('value');
            if ($current === null || $current === '') {
                DB::table('settings')->updateOrInsert(['key' => $key], ['value' => $value, 'updated_at' => $now, 'created_at' => $now]);
            }
        }
        DB::table('settings')->where('key', 'contact.address')->update([
            'value' => '423, Village High Road, Sholinganallur, Chennai – 600119, Tamil Nadu, India.',
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_events');
        Schema::table('order_items', fn (Blueprint $t) => $t->dropColumn('options'));
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn(['payment_status', 'shipping', 'razorpay_order_id', 'razorpay_payment_id', 'refund_id', 'paid_at', 'cancellation_reason', 'cancel_requested_at']));
        Schema::table('enquiries', function (Blueprint $t) {
            $t->dropConstrainedForeignId('product_id');
            $t->dropColumn(['company', 'quantity', 'dimensions', 'material', 'timeline', 'attachments']);
        });
        Schema::table('projects', fn (Blueprint $t) => $t->dropColumn(['slug', 'requirement', 'challenge', 'solution', 'material_process', 'outcome', 'gallery', 'is_featured']));
        Schema::table('products', fn (Blueprint $t) => $t->dropColumn(['purchase_type', 'options']));
        Schema::dropIfExists('categories');

        foreach (['sculptures-statues' => 'hindu-deity-sculptures', 'home-desk-decor' => 'decorative-sculptures', 'miniatures-personalised-gifts' => 'premium-figurines'] as $new => $old) {
            DB::table('products')->where('category', $new)->update(['category' => $old]);
        }
    }
};
