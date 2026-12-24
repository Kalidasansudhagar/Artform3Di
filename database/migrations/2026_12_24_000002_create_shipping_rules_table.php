<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Shipping rules (first active match by priority sets the charge) and the snapshot saved on each order. */
    public function up(): void
    {
        Schema::create('shipping_rules', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('region', 100);
            $table->string('rule_type', 30); // pincode_prefix, pincode, city, state, country
            $table->longText('rule_value')->nullable();
            $table->decimal('shipping_charge', 10, 2)->default(0);
            $table->decimal('free_shipping_threshold', 10, 2)->nullable();
            $table->unsignedInteger('priority')->default(1);
            $table->string('status', 10)->default('active'); // active / inactive
            $table->string('notes', 500)->nullable();
            $table->timestamps();

            $table->index(['status', 'priority']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('shipping_rule_id')->nullable()->after('shipping')->constrained('shipping_rules')->nullOnDelete();
            $table->string('shipping_rule_name', 100)->nullable()->after('shipping_rule_id');
            $table->string('shipping_region', 100)->nullable()->after('shipping_rule_name');
            $table->string('shipping_pincode', 10)->nullable()->after('shipping_region');
            $table->string('shipping_match_reason', 255)->nullable()->after('shipping_pincode');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('shipping_rule_id');
            $table->dropColumn(['shipping_rule_name', 'shipping_region', 'shipping_pincode', 'shipping_match_reason']);
        });
        Schema::dropIfExists('shipping_rules');
    }
};
