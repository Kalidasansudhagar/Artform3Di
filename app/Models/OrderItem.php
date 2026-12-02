<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['product_id', 'product_name', 'product_slug', 'image', 'options', 'unit_price', 'quantity', 'line_total'])]
class OrderItem extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return ['options' => 'array'];
    }

    /** "Size: H 24 cm · Finish: Graphite" */
    public function getOptionsLabelAttribute(): ?string
    {
        return $this->options ? collect($this->options)->map(fn ($v, $k) => "{$k}: {$v}")->implode(' · ') : null;
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
