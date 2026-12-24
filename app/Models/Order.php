<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'status', 'payment_method', 'payment_status', 'subtotal', 'shipping', 'shipping_rule_id', 'shipping_rule_name', 'shipping_region', 'shipping_pincode', 'shipping_match_reason', 'total', 'customer_name', 'customer_email', 'customer_phone', 'shipping_address', 'notes', 'admin_notes', 'razorpay_order_id', 'razorpay_payment_id', 'refund_id', 'paid_at', 'cancellation_reason', 'cancel_requested_at'])]
class Order extends Model
{
    /** Status => [label, badge tone]. Tones map to the admin status-badge component. */
    public const STATUSES = [
        'pending' => ['Pending', 'warning'],
        'confirmed' => ['Confirmed', 'neutral'],
        'printing' => ['Printing', 'neutral'],
        'shipped' => ['Shipped', 'neutral'],
        'delivered' => ['Delivered', 'good'],
        'cancelled' => ['Cancelled', 'critical'],
    ];

    public const PAYMENT_METHODS = [
        'razorpay' => 'Online payment (Razorpay)',
        'cod' => 'Cash on delivery',
        'upi' => 'UPI / bank transfer after confirmation', // older orders
    ];

    /** Payment status => [label, badge tone]. */
    public const PAYMENT_STATUSES = [
        'unpaid' => ['Unpaid', 'warning'],
        'paid' => ['Paid', 'good'],
        'failed' => ['Payment failed', 'critical'],
        'refunded' => ['Refunded', 'neutral'],
    ];

    /** Statuses in which a customer may still ask to cancel (before production). */
    public const CANCELLABLE = ['pending', 'confirmed'];

    protected function casts(): array
    {
        return [
            'shipping_address' => 'array',
            'subtotal' => 'integer',
            'shipping' => 'integer',
            'total' => 'integer',
            'paid_at' => 'datetime',
            'cancel_requested_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->latest();
    }

    public function getNumberAttribute(): string
    {
        return 'AF-'.str_pad((string) $this->id, 5, '0', STR_PAD_LEFT);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status][0] ?? ucfirst($this->status);
    }

    public function getStatusToneAttribute(): string
    {
        return self::STATUSES[$this->status][1] ?? 'neutral';
    }

    public function getPaymentLabelAttribute(): string
    {
        return self::PAYMENT_METHODS[$this->payment_method] ?? $this->payment_method;
    }

    public function getPaymentStatusLabelAttribute(): string
    {
        return self::PAYMENT_STATUSES[$this->payment_status][0] ?? ucfirst((string) $this->payment_status);
    }

    public function getPaymentStatusToneAttribute(): string
    {
        return self::PAYMENT_STATUSES[$this->payment_status][1] ?? 'neutral';
    }

    /** An online-payment order that has not been paid yet (and is still open). */
    public function needsPayment(): bool
    {
        return $this->payment_method === 'razorpay' && in_array($this->payment_status, ['unpaid', 'failed'], true) && $this->status !== 'cancelled';
    }

    public function canRequestCancellation(): bool
    {
        return in_array($this->status, self::CANCELLABLE, true) && ! $this->cancel_requested_at;
    }

    /**
     * Record a successful Razorpay payment. Idempotent: returns false if the order
     * was already marked paid (e.g. a duplicate webhook after the browser callback).
     */
    public function markPaid(?string $paymentId): bool
    {
        if ($this->payment_status === 'paid' || $this->payment_status === 'refunded') {
            return false;
        }
        $this->forceFill([
            'payment_status' => 'paid',
            'razorpay_payment_id' => $paymentId ?: $this->razorpay_payment_id,
            'paid_at' => now(),
            'status' => $this->status === 'pending' ? 'confirmed' : $this->status,
        ])->save();

        return true;
    }

    /** Address lines for display, without empty parts. */
    public function getAddressLinesAttribute(): array
    {
        $a = $this->shipping_address ?? [];

        return array_values(array_filter([
            $a['line1'] ?? null,
            $a['line2'] ?? null,
            trim(($a['city'] ?? '').', '.($a['state'] ?? '').' '.($a['postcode'] ?? ''), ', '),
        ]));
    }

    public static function money(int $amount): string
    {
        return '₹'.number_format($amount);
    }
}
