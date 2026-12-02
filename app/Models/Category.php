<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Shop category (collection), managed in Admin → Categories. */
#[Fillable(['slug', 'name', 'description', 'image', 'sort_order', 'is_active'])]
class Category extends Model
{
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'category', 'slug');
    }

    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }

    public function toCatalogArray(): array
    {
        return [
            'slug' => $this->slug,
            'title' => $this->name,
            'name' => $this->name,
            'text' => $this->description,
            'category' => $this->slug,
            'image' => $this->image ?: 'assets/images/collections/sculptures-statues.svg',
            'url' => route('shop.category', $this->slug),
        ];
    }
}
