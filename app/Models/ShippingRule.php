<?php

namespace App\Models;

use App\Support\Shipping\ShippingDestination;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * One shipping rule: "if the address matches X, charge ₹Y" (optionally free above ₹Z).
 * Checkout uses the first active rule that matches, lowest priority number first.
 */
class ShippingRule extends Model
{
    /** Type => [admin label, what it compares, hint under the values box]. */
    public const TYPES = [
        'pincode_prefix' => ['PIN code starts with', 'PIN code', 'Digits a PIN starts with, e.g. 7, 8 or 600, 601.'],
        'pincode' => ['PIN code list / range', 'PIN code', 'Full 6-digit PINs or ranges, e.g. 600001-600130, 603103.'],
        'city' => ['City name', 'City name', 'Every spelling customers type, e.g. Chennai, Madras. Must match exactly (capitals ignored).'],
        'state' => ['State name', 'State name', 'States exactly as in the checkout list, e.g. Tamil Nadu, Kerala.'],
        'country' => ['Country', 'Country', '2-letter country code. IN = every address in India (use for “Rest of India”).'],
    ];

    protected $fillable = ['name', 'region', 'rule_type', 'rule_value', 'shipping_charge', 'free_shipping_threshold', 'priority', 'status', 'notes'];

    protected function casts(): array
    {
        return [
            'shipping_charge' => 'decimal:2',
            'free_shipping_threshold' => 'decimal:2',
            'priority' => 'integer',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    /** Lowest priority number first; same priority → oldest rule first. */
    public function scopeInPriorityOrder(Builder $query): Builder
    {
        return $query->orderBy('priority')->orderBy('id');
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->rule_type][1] ?? $this->rule_type;
    }

    /** Split on commas or new lines, trim, drop empties. */
    public static function splitValues(?string $raw): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/[,\r\n]+/', (string) $raw) ?: []), fn ($v) => $v !== ''));
    }

    public function valueList(): array
    {
        return self::splitValues($this->rule_value);
    }

    /** A readable reason when this rule matches the destination, otherwise null. */
    public function matches(ShippingDestination $destination): ?string
    {
        $values = $this->valueList();
        if ($values === []) {
            return null; // an empty list never matches
        }

        return match ($this->rule_type) {
            'pincode_prefix' => $this->matchPrefix($destination, $values),
            'pincode' => $this->matchPincode($destination, $values),
            'city' => $this->matchText($destination->city, $values, 'City'),
            'state' => $this->matchText($destination->state, $values, 'State'),
            'country' => $this->matchText($destination->country, $values, 'Country'),
            default => null,
        };
    }

    private function matchPrefix(ShippingDestination $destination, array $values): ?string
    {
        if (! $destination->hasValidPincode()) {
            return null;
        }
        foreach ($values as $prefix) {
            if (ctype_digit($prefix) && str_starts_with($destination->pincode, $prefix)) {
                return "PIN code {$destination->pincode} starts with {$prefix}";
            }
        }

        return null;
    }

    private function matchPincode(ShippingDestination $destination, array $values): ?string
    {
        if (! $destination->hasValidPincode()) {
            return null;
        }
        $pin = (int) $destination->pincode;
        foreach ($values as $value) {
            if (preg_match('/^(\d{6})\s*-\s*(\d{6})$/', $value, $m)) {
                if ($pin >= (int) $m[1] && $pin <= (int) $m[2]) {
                    return "PIN code {$destination->pincode} is in range {$m[1]}-{$m[2]}";
                }
            } elseif ($value === $destination->pincode) {
                return "PIN code {$destination->pincode} is listed";
            }
        }

        return null;
    }

    /** Exact match ignoring capitals (no "contains" or fuzzy matching). */
    private function matchText(string $field, array $values, string $label): ?string
    {
        if ($field === '') {
            return null;
        }
        $needle = mb_strtolower($field);
        foreach ($values as $value) {
            if (mb_strtolower(preg_replace('/\s+/', ' ', $value)) === $needle) {
                return "{$label} match ({$value})";
            }
        }

        return null;
    }
}
