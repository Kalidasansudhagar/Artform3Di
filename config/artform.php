<?php

/*
|--------------------------------------------------------------------------
| ARTFORM 3Di brand settings
|--------------------------------------------------------------------------
|
| Defaults for the values editable in Admin → Settings (stored in the
| settings table and applied per request by ApplySiteSettings).
|
*/

return [

    'tagline' => 'Where design meets technology',

    // Optional admin features. Payment links (Admin → Payment links) are hidden until
    // ARTFORM_PAYMENT_LINKS=true is set in .env; the code stays in place.
    'features' => [
        'payment_links' => (bool) env('ARTFORM_PAYMENT_LINKS', false),
    ],

    // Approved business details from the client brief. Admin → Settings overrides these.
    'contact' => [
        'email' => env('ARTFORM_EMAIL', 'artform3di@gmail.com'),
        'phone' => env('ARTFORM_PHONE', '+91 63812 98393'),
        'address' => env('ARTFORM_ADDRESS', '423, Village High Road, Sholinganallur, Chennai – 600119, Tamil Nadu, India.'),
        'hours' => env('ARTFORM_HOURS'),
    ],

    'brand' => [
        'management' => 'Anitha Vignesh – Managed by Vignesh P.',
    ],

    'social' => [
        'Instagram' => env('ARTFORM_INSTAGRAM', 'https://www.instagram.com/artform3di/'),
        'LinkedIn' => env('ARTFORM_LINKEDIN'),
        'YouTube' => env('ARTFORM_YOUTUBE'),
        'Facebook' => env('ARTFORM_FACEBOOK'),
    ],

    // Proposed figures from the brief — to be confirmed against the actual setup (Admin → Settings).
    'capability' => [
        'machines' => '15+',
        'build_volume' => '250 × 250 × 250 mm to 400 × 400 × 400 mm',
        'materials' => 'PLA, PETG, ABS, ASA and TPU',
        'design' => 'Custom CAD designing and modelling in SolidWorks and Fusion 360',
        'production' => 'Small-batch and bulk production, subject to capacity and project review',
    ],

    'shop' => [
        'shipping_fee' => 0,
        'free_shipping_above' => null,
        'free_shipping_on' => '1',
        'delivery_estimate' => null,
        'cod_enabled' => '1',
    ],

    'notify' => [
        'email' => env('ARTFORM_NOTIFY_EMAIL'),
    ],

    'seo' => [
        'ga4_id' => env('GA4_MEASUREMENT_ID'),
        'gsc_verification' => env('GOOGLE_SITE_VERIFICATION'),
    ],

    // Empty = the draft text in App\Support\Policies is shown.
    'policy' => [
        'privacy' => null,
        'terms' => null,
        'shipping' => null,
        'refund' => null,
    ],

    // Drop the client's footage at these paths; the hero falls back to the
    // animated print sequence while the files are missing.
    'hero_video' => [
        'desktop' => 'assets/videos/hero-printing.mp4',
        'mobile' => 'assets/videos/hero-printing-mobile.mp4',
        'poster' => 'assets/images/hero/hero-poster.svg',
    ],


    /*
    | Site lock: while testing, visitors must enter this username and password
    | (browser sign-in box). Leave either empty to open the site to everyone.
    */
    'site_lock' => [
        'user' => env('SITE_LOCK_USER'),
        'password' => env('SITE_LOCK_PASSWORD'),
    ],
];
