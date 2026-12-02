<?php

namespace App\Models;

use App\Support\Catalog;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

#[Fillable(['name', 'slug', 'category', 'summary', 'description', 'price', 'purchase_type', 'options', 'badge', 'material', 'dimensions', 'weight', 'images', 'is_active', 'sort_order'])]
class Product extends Model
{
    protected function casts(): array
    {
        return [
            'images' => 'array',
            'options' => 'array',
            'price' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }

    public function getCategoryNameAttribute(): string
    {
        return Catalog::categories()[$this->category] ?? Str::headline($this->category);
    }

    /** Standard products are bought online; custom ones (or ones without a price) go through a quote. */
    public function getIsBuyableAttribute(): bool
    {
        return $this->purchase_type !== 'quote' && $this->price > 0;
    }

    /**
     * Variant groups, cleaned: [{name, values: [{label, price}]}]. "price" is the
     * amount added to the base price (0 for no change).
     */
    public function variantGroups(): array
    {
        return collect($this->options ?? [])
            ->map(fn ($g) => [
                'name' => trim((string) ($g['name'] ?? '')),
                'values' => collect($g['values'] ?? [])
                    ->map(fn ($v) => ['label' => trim((string) ($v['label'] ?? '')), 'price' => max(0, (int) ($v['price'] ?? 0))])
                    ->filter(fn ($v) => $v['label'] !== '')->values()->all(),
            ])
            ->filter(fn ($g) => $g['name'] !== '' && $g['values'])
            ->values()->all();
    }

    /**
     * Resolve a customer's choice ([group name => value label]) against the variant groups.
     * Returns [selected options, extra price], or null if any group is missing or invalid.
     */
    public function resolveOptions(array $choice): ?array
    {
        $selected = [];
        $extra = 0;
        foreach ($this->variantGroups() as $group) {
            $value = collect($group['values'])->firstWhere('label', $choice[$group['name']] ?? null);
            if (! $value) {
                return null;
            }
            $selected[$group['name']] = $value['label'];
            $extra += $value['price'];
        }

        return [$selected, $extra];
    }

    /** The array shape the shop views and product card were built around. */
    public function toCatalogArray(): array
    {
        $images = array_values(array_filter($this->images ?? []));
        if (! $images) {
            $images = ['assets/images/collections/bespoke.svg'];
        }
        // The card and gallery expect at least three images; repeat the last one if fewer were uploaded.
        while (count($images) < 3) {
            $images[] = end($images);
        }

        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'name' => $this->name,
            'category' => $this->category,
            'category_name' => $this->category_name,
            'price' => $this->price ?? 0,
            'price_label' => $this->is_buyable ? '₹'.number_format($this->price) : ($this->price ? 'From ₹'.number_format($this->price) : 'Price on request'),
            'buyable' => $this->is_buyable,
            'variants' => $this->variantGroups(),
            'category_url' => route('shop.category', $this->category),
            'badge' => $this->badge,
            'material' => $this->material ?: 'Confirmed when you order',
            'dimensions' => $this->dimensions ?: 'On request',
            'weight' => $this->weight ?: '—',
            'images' => $images,
            'image' => $images[0],
            'image_url' => asset($images[0]),
            'url' => route('shop.show', $this->slug),
            'excerpt' => $this->summary ?: 'A 3D printed piece made in our Sholinganallur, Chennai studio, with painting and finishing available on selected parts.',
            'description' => $this->description,
            'model' => null,
        ];
    }
}
