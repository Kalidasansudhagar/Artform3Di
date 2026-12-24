<?php

namespace App\Support\Shipping;

use App\Models\ShippingRule;
use Illuminate\Support\Collection;

/**
 * The one place shipping is priced (cart, checkout preview, admin test box and placing the order).
 * The first active rule that matches the address sets the charge; otherwise the default fee applies.
 * The order amount for free-shipping thresholds is the cart subtotal (before shipping).
 */
class ShippingService
{
    private ?Collection $rules = null;

    public function quote(int|float $orderAmount, ShippingDestination $destination): ShippingQuote
    {
        $freeOn = self::freeShippingOn();

        if (! $destination->isEmpty()) {
            foreach ($this->activeRules() as $rule) {
                $reason = $rule->matches($destination);
                if ($reason === null) {
                    continue;
                }

                $charge = (float) $rule->shipping_charge;
                $threshold = $rule->free_shipping_threshold !== null ? (float) $rule->free_shipping_threshold : null;
                $free = $freeOn && $threshold !== null && $orderAmount >= $threshold;
                if ($threshold !== null && $freeOn) {
                    $reason .= '; free above ₹'.number_format($threshold);
                }

                return new ShippingQuote(round($free ? 0 : $charge, 2), $rule->id, $rule->name, $rule->region, $reason, $free);
            }
        }

        [$fee, $threshold] = [self::defaultFee(), self::defaultThreshold()];
        $free = $freeOn && $threshold !== null && $orderAmount >= $threshold;

        return new ShippingQuote(
            round($free ? 0 : $fee, 2), null, null, 'Standard',
            $destination->isEmpty() ? 'No address yet; default shipping fee' : 'No shipping rule matched; default shipping fee',
            $free,
        );
    }

    /** Active rules in priority order, loaded once per request. */
    public function activeRules(): Collection
    {
        return $this->rules ??= ShippingRule::query()->active()->inPriorityOrder()->get();
    }

    public function hasActiveRules(): bool
    {
        return $this->activeRules()->isNotEmpty();
    }

    /** Forget the loaded rules (after an admin edit in the same request). */
    public function refresh(): void
    {
        $this->rules = null;
    }

    public static function defaultFee(): float
    {
        return max(0, (float) config('artform.shop.shipping_fee'));
    }

    public static function defaultThreshold(): ?float
    {
        $value = config('artform.shop.free_shipping_above');

        return $value === null || $value === '' || (float) $value <= 0 ? null : (float) $value;
    }

    public static function freeShippingOn(): bool
    {
        return (bool) config('artform.shop.free_shipping_on', true);
    }
}
