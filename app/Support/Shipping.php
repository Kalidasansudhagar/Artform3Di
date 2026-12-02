<?php

namespace App\Support;

/** Shipping charge and delivery estimate from Admin → Settings → Shop & delivery. */
class Shipping
{
    public static function fee(int $subtotal): int
    {
        $threshold = (int) config('artform.shop.free_shipping_above');
        if ($subtotal <= 0 || ($threshold > 0 && $subtotal >= $threshold)) {
            return 0;
        }

        return max(0, (int) config('artform.shop.shipping_fee'));
    }

    public static function label(int $subtotal): string
    {
        $fee = self::fee($subtotal);

        return $fee ? '₹'.number_format($fee) : 'Free';
    }

    /** "Free shipping on orders above ₹X" when a threshold is set and a fee applies below it. */
    public static function freeAboveNote(): ?string
    {
        $threshold = (int) config('artform.shop.free_shipping_above');

        return $threshold > 0 && (int) config('artform.shop.shipping_fee') > 0 ? 'Free shipping on orders above ₹'.number_format($threshold).'.' : null;
    }

    public static function estimate(): ?string
    {
        return config('artform.shop.delivery_estimate') ?: null;
    }

    public static function codEnabled(): bool
    {
        return (bool) config('artform.shop.cod_enabled');
    }
}
