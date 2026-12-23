<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['name', 'company', 'email', 'phone', 'subject', 'message', 'quantity', 'dimensions', 'material', 'timeline', 'product_id', 'attachments', 'status', 'admin_notes'])]
class Enquiry extends Model
{
    /** Status => [label, badge tone]. Tones map to the admin status-badge component. */
    public const STATUSES = [
        'new' => ['New', 'warning'],
        'in_progress' => ['In progress', 'neutral'],
        'quoted' => ['Quoted', 'neutral'],
        'won' => ['Won', 'good'],
        'closed' => ['Closed', 'critical'],
    ];

    /** Status as the customer sees it in My Account → My quotes. */
    public const CUSTOMER_LABELS = [
        'new' => 'Received',
        'in_progress' => 'In review',
        'quoted' => 'Quote sent',
        'won' => 'Confirmed',
        'closed' => 'Closed',
    ];

    public function getCustomerStatusAttribute(): string
    {
        return self::CUSTOMER_LABELS[$this->status] ?? ucfirst(str_replace('_', ' ', $this->status));
    }

    protected function casts(): array
    {
        return ['attachments' => 'array'];
    }

    public function replies(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(EnquiryReply::class)->oldest();
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status][0] ?? ucfirst($this->status);
    }

    public function getStatusToneAttribute(): string
    {
        return self::STATUSES[$this->status][1] ?? 'neutral';
    }
}
