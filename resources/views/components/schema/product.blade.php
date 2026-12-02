{{-- Product structured data for a product page. --}}
@props(['product'])

@php
    $data = [
        '@context' => 'https://schema.org',
        '@type' => 'Product',
        'name' => $product['name'],
        'description' => $product['excerpt'],
        'image' => array_map(fn ($image) => asset($image), array_values(array_unique($product['images']))),
        'sku' => $product['slug'],
        'category' => $product['category_name'],
        'brand' => ['@type' => 'Brand', 'name' => 'Artform 3Di'],
    ];
    if ($product['buyable']) {
        $data['offers'] = [
            '@type' => 'Offer',
            'url' => $product['url'],
            'priceCurrency' => 'INR',
            'price' => $product['price'],
            'availability' => 'https://schema.org/MadeToOrder',
            'seller' => ['@id' => url('/').'#business'],
        ];
    }
@endphp
@push('schema')
<script type="application/ld+json">{!! json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush
