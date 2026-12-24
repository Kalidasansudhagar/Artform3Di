<?php

namespace App\Support;

/** States and union territories, as used by the checkout dropdown and the state shipping rules. */
class IndianStates
{
    public const ALL = [
        'Andaman and Nicobar Islands', 'Andhra Pradesh', 'Arunachal Pradesh', 'Assam', 'Bihar', 'Chandigarh',
        'Chhattisgarh', 'Dadra and Nagar Haveli and Daman and Diu', 'Delhi', 'Goa', 'Gujarat', 'Haryana',
        'Himachal Pradesh', 'Jammu and Kashmir', 'Jharkhand', 'Karnataka', 'Kerala', 'Ladakh', 'Lakshadweep',
        'Madhya Pradesh', 'Maharashtra', 'Manipur', 'Meghalaya', 'Mizoram', 'Nagaland', 'Odisha', 'Puducherry',
        'Punjab', 'Rajasthan', 'Sikkim', 'Tamil Nadu', 'Telangana', 'Tripura', 'Uttar Pradesh', 'Uttarakhand',
        'West Bengal',
    ];

    /** The official spelling for a typed state ("tamil nadu" → "Tamil Nadu"), or null when unknown. */
    public static function canonical(?string $state): ?string
    {
        $key = mb_strtolower(preg_replace('/\s+/', ' ', trim((string) $state)));
        foreach (self::ALL as $name) {
            if (mb_strtolower($name) === $key) {
                return $name;
            }
        }

        return null;
    }
}
