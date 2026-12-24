<?php

namespace App\Support\Shipping;

/** The result of pricing one address: charge, which rule (if any), region and the reason. */
final class ShippingQuote
{
    public function __construct(
        public readonly float $charge,
        public readonly ?int $ruleId,
        public readonly ?string $ruleName,
        public readonly string $region,
        public readonly string $reason,
        public readonly bool $free = false,
    ) {}

    /** Orders store whole rupees. */
    public function amount(): int
    {
        return (int) round($this->charge);
    }

    /** Snapshot saved on the order, so editing or deleting a rule never changes past orders. */
    public function toOrderAttributes(ShippingDestination $destination): array
    {
        return [
            'shipping' => $this->amount(),
            'shipping_rule_id' => $this->ruleId,
            'shipping_rule_name' => $this->ruleName,
            'shipping_region' => $this->region,
            'shipping_pincode' => $destination->pincode !== '' ? $destination->pincode : null,
            'shipping_match_reason' => mb_substr($this->reason, 0, 255),
        ];
    }

    public function toArray(): array
    {
        return [
            'charge' => $this->amount(),
            'label' => $this->amount() ? '₹'.number_format($this->amount()) : 'Free',
            'free' => $this->free,
            'rule_id' => $this->ruleId,
            'rule' => $this->ruleName,
            'region' => $this->region,
            'reason' => $this->reason,
        ];
    }
}
