{{-- BreadcrumbList structured data. $items: [[name, url], …] starting after Home. --}}
@props(['items'])

@php
    $list = collect([['Home', route('home')], ...$items])->values()->map(fn ($item, $i) => [
        '@type' => 'ListItem', 'position' => $i + 1, 'name' => html_entity_decode($item[0]), 'item' => $item[1],
    ])->all();
@endphp
@push('schema')
<script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $list], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush
