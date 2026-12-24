<?php

namespace Database\Seeders;

use App\Models\ShippingRule;
use Illuminate\Database\Seeder;

/**
 * The client's shipping rate card (from shipping_rules.sql).
 * Safe to run again: rules are matched by name and updated, never duplicated.
 *
 *   php artisan db:seed --class=ShippingRulesSeeder --force
 */
class ShippingRulesSeeder extends Seeder
{
    public function run(): void
    {
        // [name, region, type, values, charge, priority, status, notes]
        $rules = [
            ['Special PIN (starts with 7 or 8)', 'Special PIN', 'pincode_prefix', '7, 8', 320, 1, 'inactive', null],
            ['Chennai', 'Chennai', 'city', 'Chennai, Madras', 86, 1, 'active', null],
            ['Mumbai', 'Mumbai', 'city', 'Mumbai, Bombay, Mumbai City, Mumbai Suburban', 180, 2, 'active', 'Mumbai only. The rest of Maharashtra pays the Rest of India rate.'],
            ['Tamil Nadu', 'Tamil Nadu', 'state', 'Tamil Nadu', 130, 3, 'inactive', null],
            ['Kolkata', 'Kolkata', 'city', 'Kolkata, Calcutta', 183, 3, 'active', 'Kolkata only. The rest of West Bengal pays the Rest of India rate.'],
            ['South Zone', 'South Zone', 'state', null, 146, 4, 'inactive', "Awaiting the client's list of South Zone states. Add them, then enable this rule."],
            ['Rest of Tamil Nadu', 'Rest of Tamil Nadu', 'state', 'Tamil Nadu', 128, 4, 'active', 'Chennai is matched first (above), so this is every other Tamil Nadu address.'],
            ['Metro City', 'Metro City', 'city', null, 255, 5, 'inactive', "Awaiting the client's list of metro cities (or their PIN codes). Add them, then enable this rule."],
            ['Andhra Pradesh', 'Andhra Pradesh', 'state', 'Andhra Pradesh', 158, 5, 'active', null],
            ['Kerala', 'Kerala', 'state', 'Kerala', 161, 6, 'active', null],
            ['Karnataka', 'Karnataka', 'state', 'Karnataka', 170, 7, 'active', null],
            ['Telangana', 'Telangana', 'state', 'Telangana', 158, 8, 'active', null],
            ['Delhi', 'Delhi', 'state', 'Delhi', 186, 9, 'active', null],
            ['Special Destination States', 'Special Destination', 'state', 'Himachal Pradesh, Nagaland, Mizoram, Meghalaya, Sikkim, Arunachal Pradesh, Jammu and Kashmir', 195, 10, 'active', 'Arunachal Pradesh was on both the Rest of India list and this list; it is charged here (₹195) because this rule is checked first.'],
            ['Rest of India', 'Rest of India', 'country', 'IN', 190, 11, 'active', 'Everywhere not matched above: Assam, Bihar, Chhattisgarh, Goa, Gujarat, Haryana, Jharkhand, Madhya Pradesh, Manipur, Odisha, Punjab, Rajasthan, Tripura, Uttar Pradesh, Uttarakhand, West Bengal and the rest of Maharashtra, plus any other state or territory that is not on the rate card (for example Puducherry and Ladakh).'],
        ];

        foreach ($rules as [$name, $region, $type, $values, $charge, $priority, $status, $notes]) {
            ShippingRule::query()->updateOrCreate(['name' => $name], [
                'region' => $region,
                'rule_type' => $type,
                'rule_value' => $values,
                'shipping_charge' => $charge,
                'free_shipping_threshold' => null,
                'priority' => $priority,
                'status' => $status,
                'notes' => $notes,
            ]);
        }
    }
}
