<?php

namespace App\Models;

use App\Support\Contact;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A Razorpay payment link sent to a customer (quotes, custom orders, advances). Admin → Payment links. */
#[Fillable(['razorpay_link_id', 'short_url', 'amount', 'description', 'customer_name', 'customer_email', 'customer_phone', 'enquiry_id', 'order_id', 'status', 'expires_at', 'paid_at', 'notes', 'created_by'])]
class PaymentLink extends Model
{
    /** Status => [label, badge tone]. */
    public const STATUSES = [
        'created' => ['Awaiting payment', 'warning'],
        'paid' => ['Paid', 'good'],
        'cancelled' => ['Cancelled', 'neutral'],
        'expired' => ['Expired', 'critical'],
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'expires_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public function enquiry(): BelongsTo
    {
        return $this->belongsTo(Enquiry::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function getNumberAttribute(): string
    {
        return 'PL-'.str_pad((string) $this->id, 5, '0', STR_PAD_LEFT);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status][0] ?? ucfirst($this->status);
    }

    public function getStatusToneAttribute(): string
    {
        return self::STATUSES[$this->status][1] ?? 'neutral';
    }

    public function isOpen(): bool
    {
        return $this->status === 'created';
    }

    /** WhatsApp chat with the customer, with the link ready to send. */
    public function getWhatsappUrlAttribute(): ?string
    {
        $url = Contact::whatsappUrl($this->customer_phone ?? '');
        if (! $url || ! $this->short_url) {
            return null;
        }
        $text = "Hi {$this->customer_name}, here is your Artform 3Di payment link for {$this->description} (₹".number_format($this->amount)."): {$this->short_url}";

        return $url.'?text='.rawurlencode($text);
    }
}
