<?php

namespace App\Support;

use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentLink;
use Illuminate\Support\Carbon;
use Throwable;

/**
 * Keeps Admin → Payments up to date: every Razorpay payment (captured or failed),
 * cash collected on delivery, payment-link payments and refunds.
 */
class Payments
{
    /**
     * Save or update a Razorpay payment from a payment entity (webhook payload or API response).
     * Safe to call repeatedly for the same payment id.
     */
    public static function recordRazorpay(array $entity, ?Order $order = null, ?PaymentLink $link = null): ?Payment
    {
        $id = $entity['id'] ?? null;
        if (! $id) {
            return null;
        }

        $payment = Payment::query()->firstOrNew(['razorpay_payment_id' => $id]);
        $status = match ($entity['status'] ?? 'captured') {
            'captured' => 'captured',
            'failed' => 'failed',
            'refunded' => 'refunded',
            default => 'pending', // created / authorized
        };
        // Never move a received or refunded payment back to pending/failed (events can arrive out of order).
        if (in_array($payment->status, ['captured', 'refunded'], true) && in_array($status, ['pending', 'failed'], true)) {
            $status = $payment->status;
        }

        $order ??= $payment->order ?? (isset($entity['order_id']) ? Order::query()->where('razorpay_order_id', $entity['order_id'])->first() : null);

        $payment->fill(array_filter([
            'order_id' => $order?->id ?? $payment->order_id,
            'payment_link_id' => $link?->id ?? $payment->payment_link_id,
            'provider' => 'razorpay',
            'razorpay_order_id' => $entity['order_id'] ?? $payment->razorpay_order_id,
            'amount' => isset($entity['amount']) ? intdiv((int) $entity['amount'], 100) : ($payment->amount ?? $order?->total ?? $link?->amount ?? 0),
            'currency' => $entity['currency'] ?? 'INR',
            'status' => $status,
            'method' => $entity['method'] ?? $payment->method,
            'method_detail' => self::methodDetail($entity) ?? $payment->method_detail,
            'customer_name' => $order?->customer_name ?? $link?->customer_name ?? $payment->customer_name,
            'email' => $entity['email'] ?? $order?->customer_email ?? $link?->customer_email ?? $payment->email,
            'contact' => $entity['contact'] ?? $order?->customer_phone ?? $link?->customer_phone ?? $payment->contact,
            'description' => $entity['description'] ?? ($order ? 'Order '.$order->number : ($link?->description ?? $payment->description)),
            'error_description' => $entity['error_description'] ?? null,
            'fee' => isset($entity['fee']) ? intdiv((int) $entity['fee'], 100) : $payment->fee,
            'paid_at' => $status === 'captured' ? ($payment->paid_at ?? (isset($entity['created_at']) ? Carbon::createFromTimestamp($entity['created_at']) : now())) : $payment->paid_at,
            'payload' => $entity ?: $payment->payload,
        ], fn ($v) => $v !== null));
        $payment->save();

        return $payment;
    }

    /** Record a Razorpay payment by id, fetching its details from Razorpay when possible. */
    public static function recordRazorpayById(string $paymentId, ?Order $order = null, ?PaymentLink $link = null): ?Payment
    {
        try {
            $entity = Razorpay::fetchPayment($paymentId);
        } catch (Throwable $e) {
            report($e);
            $entity = ['id' => $paymentId, 'status' => 'captured', 'amount' => (($order?->total ?? $link?->amount) ?? 0) * 100];
        }

        return self::recordRazorpay($entity, $order, $link);
    }

    /** Cash collected for a cash-on-delivery order (marked Paid in Admin → Orders). */
    public static function recordCash(Order $order): Payment
    {
        return Payment::query()->firstOrCreate(
            ['order_id' => $order->id, 'provider' => 'cash'],
            [
                'amount' => $order->total, 'status' => 'captured', 'method' => 'cash',
                'customer_name' => $order->customer_name, 'email' => $order->customer_email, 'contact' => $order->customer_phone,
                'description' => 'Order '.$order->number, 'paid_at' => now(),
            ],
        );
    }

    public static function markRefunded(?string $paymentId, ?string $refundId, int $amount, ?Order $order = null): void
    {
        $query = Payment::query()->where('status', 'captured');
        $paymentId ? $query->where('razorpay_payment_id', $paymentId) : $query->where('order_id', $order?->id ?? 0);
        $query->update(['status' => 'refunded', 'refund_id' => $refundId, 'refunded_amount' => $amount, 'updated_at' => now()]);
    }

    /** "Visa •••• 1111", "UPI: name@bank", bank code or wallet name. */
    private static function methodDetail(array $entity): ?string
    {
        return match ($entity['method'] ?? null) {
            'card' => isset($entity['card']['last4']) ? trim(($entity['card']['network'] ?? 'Card').' •••• '.$entity['card']['last4']) : null,
            'upi' => ($entity['vpa'] ?? $entity['upi']['vpa'] ?? null) ? 'UPI: '.($entity['vpa'] ?? $entity['upi']['vpa']) : null,
            'netbanking' => $entity['bank'] ?? null,
            'wallet' => $entity['wallet'] ?? null,
            default => null,
        };
    }
}
