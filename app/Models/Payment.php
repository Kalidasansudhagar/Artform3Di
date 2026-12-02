<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A single payment (or attempt): Razorpay online payments, cash collected, refunds. Admin → Payments. */
#[Fillable(['order_id', 'payment_link_id', 'provider', 'razorpay_payment_id', 'razorpay_order_id', 'amount', 'currency', 'status', 'method', 'method_detail', 'customer_name', 'email', 'contact', 'description', 'error_description', 'fee', 'refund_id', 'refunded_amount', 'paid_at', 'payload'])]
class Payment extends Model
{
    /** Status => [label, badge tone]. */
    public const STATUSES = [
        'captured' => ['Received', 'good'],
        'pending' => ['Pending', 'warning'],
        'failed' => ['Failed', 'critical'],
        'refunded' => ['Refunded', 'neutral'],
    ];

    public const METHODS = [
        'upi' => 'UPI',
        'card' => 'Card',
        'netbanking' => 'Net banking',
        'wallet' => 'Wallet',
        'emi' => 'EMI',
        'cardless_emi' => 'Cardless EMI',
        'paylater' => 'Pay later',
        'bank_transfer' => 'Bank transfer',
        'cash' => 'Cash on delivery',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'fee' => 'integer',
            'refunded_amount' => 'integer',
            'paid_at' => 'datetime',
            'payload' => 'array',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function paymentLink(): BelongsTo
    {
        return $this->belongsTo(PaymentLink::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status][0] ?? ucfirst($this->status);
    }

    public function getStatusToneAttribute(): string
    {
        return self::STATUSES[$this->status][1] ?? 'neutral';
    }

    public function getMethodLabelAttribute(): string
    {
        return $this->method ? (self::METHODS[$this->method] ?? ucfirst(str_replace('_', ' ', $this->method))) : ($this->provider === 'razorpay' ? 'Online' : '—');
    }

    /** What the payment was for: an order number, a payment link, or the description. */
    public function getPurposeAttribute(): string
    {
        return match (true) {
            (bool) $this->order => 'Order '.$this->order->number,
            (bool) $this->paymentLink => $this->paymentLink->description,
            default => $this->description ?: 'Payment',
        };
    }

    public function getDashboardUrlAttribute(): ?string
    {
        return $this->razorpay_payment_id ? 'https://dashboard.razorpay.com/app/payments/'.$this->razorpay_payment_id : null;
    }
}
