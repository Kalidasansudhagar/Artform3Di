<?php

namespace App\Support\Shipping;

/**
 * A delivery address cleaned once for matching: PIN without spaces, city/state trimmed with
 * single spaces (compared in lower case), country in capitals (IN when empty).
 */
final class ShippingDestination
{
    public function __construct(
        public readonly string $pincode = '',
        public readonly string $city = '',
        public readonly string $state = '',
        public readonly string $country = 'IN',
    ) {}

    public static function fromArray(array $address): self
    {
        $text = fn ($v) => preg_replace('/\s+/', ' ', trim((string) $v));

        return new self(
            pincode: preg_replace('/\s+/', '', (string) ($address['pincode'] ?? $address['postcode'] ?? '')),
            city: $text($address['city'] ?? ''),
            state: $text($address['state'] ?? ''),
            country: strtoupper(trim((string) ($address['country'] ?? ''))) ?: 'IN',
        );
    }

    /** A valid Indian PIN: 6 digits, not starting with 0. */
    public function hasValidPincode(): bool
    {
        return (bool) preg_match('/^[1-9]\d{5}$/', $this->pincode);
    }

    /** No PIN, city or state yet (the cart, before an address is entered). */
    public function isEmpty(): bool
    {
        return $this->pincode === '' && $this->city === '' && $this->state === '';
    }
}
