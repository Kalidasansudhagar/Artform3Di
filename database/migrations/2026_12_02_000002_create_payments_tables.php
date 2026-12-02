<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Payment tracking for Admin → Payments, and Razorpay payment links the
 * studio sends for quotes and custom orders (Admin → Payment links).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_links', function (Blueprint $table) {
            $table->id();
            $table->string('razorpay_link_id')->nullable()->unique();
            $table->string('short_url')->nullable();
            $table->unsignedInteger('amount');
            $table->string('description');
            $table->string('customer_name');
            $table->string('customer_email')->nullable();
            $table->string('customer_phone', 30)->nullable();
            $table->foreignId('enquiry_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            // created (awaiting payment), paid, cancelled, expired
            $table->string('status', 20)->default('created')->index();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('payment_link_id')->nullable()->constrained()->nullOnDelete();
            $table->string('provider', 20); // razorpay, cash, manual
            $table->string('razorpay_payment_id')->nullable()->unique();
            $table->string('razorpay_order_id')->nullable()->index();
            $table->unsignedInteger('amount');
            $table->string('currency', 3)->default('INR');
            // captured (received), pending, failed, refunded
            $table->string('status', 20)->index();
            $table->string('method', 30)->nullable(); // upi, card, netbanking, wallet, cash…
            $table->string('method_detail')->nullable(); // e.g. "Visa •••• 1111", "UPI: name@bank", bank or wallet name
            $table->string('customer_name')->nullable();
            $table->string('email')->nullable();
            $table->string('contact', 30)->nullable();
            $table->string('description')->nullable();
            $table->string('error_description')->nullable();
            $table->unsignedInteger('fee')->nullable(); // Razorpay fee incl. tax, in rupees
            $table->string('refund_id')->nullable();
            $table->unsignedInteger('refunded_amount')->default(0);
            $table->timestamp('paid_at')->nullable();
            $table->json('payload')->nullable();
            $table->timestamps();
        });

        // Existing paid orders get a payment record so the history is complete.
        $now = now();
        foreach (DB::table('orders')->whereIn('payment_status', ['paid', 'refunded'])->get() as $order) {
            DB::table('payments')->insert([
                'order_id' => $order->id,
                'provider' => $order->payment_method === 'razorpay' ? 'razorpay' : 'cash',
                'razorpay_payment_id' => $order->razorpay_payment_id,
                'razorpay_order_id' => $order->razorpay_order_id,
                'amount' => $order->total,
                'status' => $order->payment_status === 'refunded' ? 'refunded' : 'captured',
                'method' => $order->payment_method === 'razorpay' ? null : 'cash',
                'customer_name' => $order->customer_name,
                'email' => $order->customer_email,
                'contact' => $order->customer_phone,
                'description' => 'Order AF-'.str_pad((string) $order->id, 5, '0', STR_PAD_LEFT),
                'refund_id' => $order->refund_id,
                'refunded_amount' => $order->payment_status === 'refunded' ? $order->total : 0,
                'paid_at' => $order->paid_at ?? $order->updated_at,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::dropIfExists('payment_links');
    }
};
