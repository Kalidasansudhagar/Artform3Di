{{-- LocalBusiness structured data (schema.org) from the business details in Admin → Settings. --}}
@php
    $data = array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'LocalBusiness',
        '@id' => url('/').'#business',
        'name' => 'Artform 3Di',
        'slogan' => 'Where Design Meets Technology',
        'description' => '3D printing, product development and custom manufacturing company in Chennai.',
        'url' => url('/'),
        'logo' => asset('assets/images/brand/logo-dark.png'),
        'image' => asset('assets/images/brand/logo-dark.png'),
        'telephone' => config('artform.contact.phone'),
        'email' => config('artform.contact.email'),
        'address' => [
            '@type' => 'PostalAddress',
            'streetAddress' => '423, Village High Road, Sholinganallur',
            'addressLocality' => 'Chennai',
            'postalCode' => '600119',
            'addressRegion' => 'Tamil Nadu',
            'addressCountry' => 'IN',
        ],
        'sameAs' => array_values(array_filter(config('artform.social'))),
    ]);
@endphp
<script type="application/ld+json">{!! json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
