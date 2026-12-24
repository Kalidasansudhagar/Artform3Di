<?php

namespace App\Support;

use App\Support\Shipping\ShippingDestination;
use App\Support\Shipping\ShippingQuote;
use App\Support\Shipping\ShippingService;

/** Shipping charge and delivery estimate from Admin → Settings → Shop & delivery. */
class Shipping
{
    /** Shipping before an address is known (cart): the default fee. */
    public static function fee(int $subtotal): int
    {
        return $subtotal <= 0 ? 0 : self::quote($subtotal)->amount();
    }

    /** Price an address with the shipping rules (Admin → Shipping rules). */
    public static function quote(int $subtotal, array $address = []): ShippingQuote
    {
        return app(ShippingService::class)->quote($subtotal, ShippingDestination::fromArray($address));
    }

    /** True when rules decide the price, so the cart shows "calculated at checkout". */
    public static function usesRules(): bool
    {
        return app(ShippingService::class)->hasActiveRules();
    }

    public static function label(int $subtotal): string
    {
        $fee = self::fee($subtotal);

        return $fee ? '₹'.number_format($fee) : 'Free';
    }

    /** "Free shipping on orders above ₹X" when a threshold is set and a fee applies below it. */
    public static function freeAboveNote(): ?string
    {
        if (self::usesRules() || ! ShippingService::freeShippingOn()) {
            return null;
        }
        $threshold = (int) ShippingService::defaultThreshold();

        return $threshold > 0 && ShippingService::defaultFee() > 0 ? 'Free shipping on orders above ₹'.number_format($threshold).'.' : null;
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
