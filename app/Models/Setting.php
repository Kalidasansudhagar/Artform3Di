<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Key/value site settings edited in Admin → Settings.
 * Keys use dot notation matching config('artform.*'), e.g. "contact.phone" or "social.Instagram".
 */
#[Fillable(['key', 'value'])]
class Setting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    /** Editable settings: key => [label, input type, group, hint]. Groups appear as cards in Admin → Settings. */
    public const FIELDS = [
        'contact.phone' => ['Phone / WhatsApp number', 'tel', 'Contact details', null],
        'contact.email' => ['Business email', 'email', 'Contact details', null],
        'contact.address' => ['Studio address', 'textarea', 'Contact details', null],
        'contact.hours' => ['Business hours', 'text', 'Contact details', 'Leave empty to hide.'],
        'contact.map_embed' => ['Google Map (Contact page)', 'map', 'Contact details', 'Google Maps → Share → Embed a map → Copy HTML, and paste it here. Leave empty to show the drawn map.'],
        'brand.management' => ['Management line', 'text', 'Contact details', 'Shown in the footer.'],
        'social.Instagram' => ['Instagram URL', 'url', 'Social links', null],
        'social.LinkedIn' => ['LinkedIn URL', 'url', 'Social links', null],
        'social.YouTube' => ['YouTube URL', 'url', 'Social links', null],
        'social.Facebook' => ['Facebook URL', 'url', 'Social links', null],
        'capability.machines' => ['Number of 3D printers', 'text', 'Manufacturing capabilities', 'Confirm the current operational count, e.g. “15+”.'],
        'capability.build_volume' => ['Build volume range', 'text', 'Manufacturing capabilities', null],
        'capability.materials' => ['Materials offered', 'text', 'Manufacturing capabilities', 'List only materials currently offered.'],
        'capability.design' => ['CAD / design capability', 'text', 'Manufacturing capabilities', null],
        'capability.production' => ['Production capability', 'text', 'Manufacturing capabilities', null],
        'shop.shipping_fee' => ['Default shipping fee (₹)', 'number', 'Shop & delivery', 'Used when no shipping rule matches the address (Admin → Shipping rules). 0 shows “Free”.'],
        'shop.free_shipping_above' => ['Default: free shipping on orders above (₹)', 'number', 'Shop & delivery', 'For the default fee only; each shipping rule has its own free-above amount. Leave empty for none.'],
        'shop.free_shipping_on' => ['Allow free shipping above a set amount', 'checkbox', 'Shop & delivery', 'Switch off to ignore every free-above amount (rules and default).'],
        'shop.delivery_estimate' => ['Delivery estimate', 'text', 'Shop & delivery', 'Shown on product pages and checkout, e.g. “Dispatched in 5–7 working days”. Leave empty to hide.'],
        'shop.cod_enabled' => ['Offer cash on delivery', 'checkbox', 'Shop & delivery', null],
        'notify.email' => ['Send order & enquiry alerts to', 'email', 'Notifications', 'Defaults to the business email.'],
        'seo.ga4_id' => ['Google Analytics 4 measurement ID', 'text', 'SEO & analytics', 'Looks like G-XXXXXXXXXX.'],
        'seo.gsc_verification' => ['Google Search Console verification code', 'text', 'SEO & analytics', 'The content value of the google-site-verification meta tag.'],
        'policy.privacy' => ['Privacy Policy', 'policy', 'Policy pages', null],
        'policy.terms' => ['Terms & Conditions', 'policy', 'Policy pages', null],
        'policy.shipping' => ['Shipping & Delivery Policy', 'policy', 'Policy pages', null],
        'policy.refund' => ['Cancellation & Refund Policy', 'policy', 'Policy pages', null],
    ];

    public static function values(): array
    {
        return static::query()->pluck('value', 'key')->all();
    }
}
