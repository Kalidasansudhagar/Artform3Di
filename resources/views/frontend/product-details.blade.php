@extends('layouts.app')

@section('title', $product['name'])
@section('og_image', asset($product['image']))
@section('og_type', 'product')
@section('description', $product['excerpt'])
@section('header_theme', 'light')

@section('content')
<x-schema.product :product="$product" />
<x-schema.breadcrumbs :items="[['Shop', route('shop.index')], [$product['category_name'], $product['category_url']], [$product['name'], $product['url']]]" />

<section class="bg-paper pt-[calc(var(--header-h)+2rem)] pb-24 lg:pt-[calc(var(--header-h)+3rem)] lg:pb-32">
    <div class="container-x">
        <nav aria-label="Breadcrumb" class="mono flex flex-wrap gap-x-2 text-smoke">
            <a href="{{ route('home') }}" class="hover:text-ink">Home</a><span>/</span>
            <a href="{{ route('shop.index') }}" class="hover:text-ink">Shop</a><span>/</span>
            <a href="{{ $product['category_url'] }}" class="hover:text-ink">{{ $product['category_name'] }}</a><span>/</span>
            <span class="text-ink">{{ $product['name'] }}</span>
        </nav>

        <div class="mt-8 grid gap-12 lg:mt-12 lg:grid-cols-12 lg:gap-16" x-data="{ view: 'photos' }">
            {{-- Gallery --}}
            <div class="min-w-0 lg:col-span-7">
                <div class="flex flex-col-reverse gap-4 lg:sticky lg:top-[calc(var(--header-h)+1.5rem)] lg:flex-row" data-gallery>
                    <div class="flex gap-3 lg:w-20 lg:flex-col" role="group" aria-label="Product images">
                        @foreach ($product['images'] as $i => $image)
                            <button type="button" data-thumb @click="view = 'photos'"
                                    class="media-frame aspect-[4/5] w-20 opacity-50 ring-1 ring-transparent transition hover:opacity-100 [&.is-active]:opacity-100 [&.is-active]:ring-ink lg:w-full"
                                    aria-label="Show image {{ $i + 1 }}">
                                <img src="{{ asset($image) }}" alt="" width="1200" height="1500" loading="lazy" decoding="async">
                            </button>
                        @endforeach
                        @if ($product['model'])
                            <button type="button" @click="view = 'model'" :class="view === 'model' && 'ring-ink opacity-100'"
                                    class="flex aspect-[4/5] w-20 flex-col items-center justify-center gap-1 bg-bone text-xs ring-1 ring-transparent lg:w-full">
                                <x-icon name="rotate-3d" class="text-xl" /> 3D
                            </button>
                        @endif
                    </div>

                    <div class="relative min-w-0 flex-1">
                        <div class="swiper swiper-clip bg-char" x-show="view === 'photos'">
                            <div class="swiper-wrapper">
                                @foreach ($product['images'] as $i => $image)
                                    <div class="swiper-slide">
                                        <img src="{{ asset($image) }}" alt="{{ $product['name'] }} — view {{ $i + 1 }}" width="1200" height="1500"
                                             class="aspect-[4/5] w-full object-cover" @if ($i) loading="lazy" @else fetchpriority="high" @endif decoding="async">
                                    </div>
                                @endforeach
                            </div>
                            <div class="absolute right-4 bottom-4 z-10 flex gap-2">
                                <button type="button" data-prev class="icon-btn bg-paper/90 text-ink backdrop-blur [&.is-disabled]:opacity-40" aria-label="Previous image"><x-icon name="arrow-left" /></button>
                                <button type="button" data-next class="icon-btn bg-paper/90 text-ink backdrop-blur [&.is-disabled]:opacity-40" aria-label="Next image"><x-icon name="arrow-right" /></button>
                            </div>
                        </div>

                        @if ($product['model'])
                            {{-- Interactive 3D preview (model-viewer is loaded only on pages that use it) --}}
                            <model-viewer x-cloak x-show="view === 'model'" src="{{ asset($product['model']) }}" poster="{{ asset($product['image']) }}"
                                          alt="Interactive 3D model of {{ $product['name'] }}" camera-controls auto-rotate shadow-intensity="1" exposure="0.9"
                                          class="block aspect-[4/5] w-full bg-bone"></model-viewer>
                        @endif

                        @if ($product['badge'])
                            <span class="pointer-events-none absolute top-4 left-4 z-10 bg-paper/90 px-3 py-1.5 text-[10px] font-semibold tracking-[0.2em] uppercase">{{ $product['badge'] }}</span>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Details --}}
            <div class="min-w-0 lg:col-span-5">
                <p class="eyebrow text-smoke" data-reveal>{{ $product['category_name'] }}</p>
                <h1 class="display mt-6 text-display-3" data-split data-split-immediate data-delay="0.2">{{ $product['name'] }}</h1>
                @php
                    // Swatch colours for common finish / colour names (others show as plain pills).
                    $swatches = ['antique bronze' => '#a8895a', 'bronze' => '#a8895a', 'ivory marble' => '#e8dfcf', 'ivory' => '#e8dfcf', 'graphite' => '#4a4c50', 'sandstone' => '#c2b4a0', 'black' => '#1a1a1c', 'white' => '#f5f3ee', 'grey' => '#8a8c90', 'gray' => '#8a8c90', 'gold' => '#c9a227', 'silver' => '#c0c3c7', 'red' => '#a5503f', 'blue' => '#3d5a80', 'green' => '#5f7a55'];
                    $customiseUrl = route('contact', ['product' => $product['slug'], 'type' => 'Product Customisation']).'#enquiry';
                @endphp

                <div x-data="productPurchase(@js(['slug' => $product['slug'], 'price' => $product['price'], 'variants' => $product['variants']]))">
                    @if ($product['buyable'])
                        <p class="mt-6 text-2xl tabular-nums" data-reveal data-delay="0.3" x-text="price">{{ $product['price_label'] }}</p>
                    @else
                        <p class="mt-6 text-2xl tabular-nums" data-reveal data-delay="0.3">{{ $product['price_label'] }}</p>
                    @endif
                    <p class="mt-8 leading-relaxed text-ink/70" data-reveal data-delay="0.35">
                        {{ $product['excerpt'] }}
                        @if ($product['buyable'])
                            Modelled in CAD and printed on our FDM print farm in Chennai.
                        @else
                            Made to order — tell us your size, material, design or quantity and we’ll send a quotation.
                        @endif
                    </p>

                    <div class="mt-10 space-y-8 border-t border-ink/10 pt-8" data-reveal data-delay="0.4">
                        @if ($product['buyable'])
                            @foreach ($product['variants'] as $group)
                                <fieldset>
                                    <legend class="mono text-smoke">{{ $group['name'] }}: <span class="text-ink" x-text="selected[@js($group['name'])]"></span></legend>
                                    <div class="mt-4 flex flex-wrap gap-3">
                                        @foreach ($group['values'] as $value)
                                            @php $swatch = $swatches[strtolower($value['label'])] ?? null; @endphp
                                            <button type="button" @click="selected[@js($group['name'])] = @js($value['label'])" :aria-pressed="selected[@js($group['name'])] === @js($value['label'])"
                                                    :class="selected[@js($group['name'])] === @js($value['label']) ? 'ring-ink' : 'ring-ink/15 hover:ring-ink/40'"
                                                    @class(['flex items-center gap-2.5 rounded-full py-1.5 text-sm ring-1 transition', 'pr-4 pl-1.5' => $swatch, 'px-4' => ! $swatch])>
                                                @if ($swatch)<span class="h-6 w-6 rounded-full ring-1 ring-ink/10" style="background: {{ $swatch }}"></span>@endif
                                                {{ $value['label'] }}@if ($value['price'])<span class="text-ink/55">+₹{{ number_format($value['price']) }}</span>@endif
                                            </button>
                                        @endforeach
                                    </div>
                                </fieldset>
                            @endforeach

                            <div class="flex flex-col gap-3 sm:flex-row">
                                <div class="flex h-14 items-center justify-between rounded-full px-2 ring-1 ring-ink/15 sm:w-36">
                                    <button type="button" class="icon-btn h-10 w-10" @click="qty = Math.max(1, qty - 1)" aria-label="Decrease quantity"><x-icon name="minus" /></button>
                                    <span class="tabular-nums" x-text="qty" aria-live="polite"></span>
                                    <button type="button" class="icon-btn h-10 w-10" @click="qty = Math.min(20, qty + 1)" aria-label="Increase quantity"><x-icon name="plus" /></button>
                                </div>
                                <x-button variant="dark" size="lg" icon="shopping-bag" class="flex-1" ::disabled="$store.ui.bagBusy" @click="add()">Add to Cart</x-button>
                            </div>
                            <div class="flex gap-3">
                                <x-button variant="outline-dark" size="lg" icon="arrow-right" class="flex-1" ::disabled="$store.ui.bagBusy" @click="buy()">Buy Now</x-button>
                                <button type="button" class="icon-btn h-14 w-14 ring-1 ring-ink/15" @click="$store.ui.toggleWish('{{ $product['slug'] }}')" aria-label="Save to wishlist">
                                    <x-icon name="heart" ::class="$store.ui.isWished('{{ $product['slug'] }}') && 'fill-current text-[#a5503f]'" />
                                </button>
                            </div>
                            @if ($estimate = \App\Support\Shipping::estimate())
                                <p class="flex items-center gap-2 text-sm text-ink/60"><x-icon name="truck" /> {{ $estimate }}</p>
                            @endif
                            <p class="text-sm text-ink/55">Need a custom size, colour or personalisation? <a href="{{ $customiseUrl }}" class="link-line is-static text-ink">Enquire for customisation</a></p>
                        @else
                            <div class="flex gap-3">
                                <x-button :href="$customiseUrl" variant="dark" size="lg" icon="arrow-right" class="flex-1">Enquire for Customisation</x-button>
                                <button type="button" class="icon-btn h-14 w-14 ring-1 ring-ink/15" @click="$store.ui.toggleWish('{{ $product['slug'] }}')" aria-label="Save to wishlist">
                                    <x-icon name="heart" ::class="$store.ui.isWished('{{ $product['slug'] }}') && 'fill-current text-[#a5503f]'" />
                                </button>
                            </div>
                            <p class="text-sm text-ink/55">Describe your requirement, quantity and dimensions, and attach reference images or design files.@if ($wa = \App\Support\Contact::whatsappUrl()) Or <a href="{{ $wa }}" target="_blank" rel="noopener" class="link-line is-static text-ink">WhatsApp us</a>.@endif</p>
                        @endif
                    </div>
                </div>

                {{-- Accordions --}}
                <div x-data="{ open: 'description' }" class="mt-12 border-t border-ink/10" data-reveal>
                    @php
                        $panels = [
                            'description' => 'Description',
                            'specifications' => 'Specifications',
                            'materials' => 'Material Details',
                            'dimensions' => 'Dimensions',
                        ];
                    @endphp
                    @foreach ($panels as $key => $label)
                        <div class="border-b border-ink/10">
                            <button type="button" @click="open = open === '{{ $key }}' ? null : '{{ $key }}'" :aria-expanded="open === '{{ $key }}'"
                                    class="flex w-full items-center justify-between py-5 text-left">
                                <span class="text-sm font-semibold tracking-[0.14em] uppercase">{{ $label }}</span>
                                <x-icon name="plus" class="transition-transform duration-500" ::class="open === '{{ $key }}' && 'rotate-45'" />
                            </button>
                            <div x-show="open === '{{ $key }}'" x-collapse @if ($key !== 'description') x-cloak @endif>
                                <div class="pb-6 text-[15px] leading-relaxed text-ink/70">
                                    @switch($key)
                                        @case('description')
                                            @if (! empty($product['description']))
                                                <p class="whitespace-pre-line">{{ $product['description'] }}</p>
                                            @else
                                                <p>{{ $product['name'] }} is part of our {{ strtolower($product['category_name']) }} range. It is modelled in CAD and printed layer by layer on our FDM print farm in Sholinganallur, Chennai. Painting is available for selected pieces.</p>
                                            @endif
                                            @break
                                        @case('specifications')
                                            <dl class="divide-y divide-ink/10">
                                                @foreach (['Category' => $product['category_name'], 'Process' => 'FDM 3D printing', 'Options' => collect($product['variants'])->pluck('name')->implode(', ') ?: 'Confirmed when you order', 'Weight' => $product['weight'], 'Made' => 'To order, in Chennai'] as $term => $value)
                                                    <div class="flex justify-between gap-6 py-2.5"><dt class="text-smoke">{{ $term }}</dt><dd class="text-right text-ink">{{ $value }}</dd></div>
                                                @endforeach
                                            </dl>
                                            @break
                                        @case('materials')
                                            <p>{{ $product['material'] }}.</p>
                                            <p class="mt-3">Material and finish can be discussed before ordering, based on how and where the piece will be used.</p>
                                            @break
                                        @case('dimensions')
                                            <p class="display text-3xl text-ink">{{ $product['dimensions'] }}</p>
                                            <p class="mt-3">Approximate. Custom scales are available on request.</p>
                                            @break
                                    @endswitch
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</section>

{{-- From model to object --}}
<section class="bg-ink text-bone">
    <div class="container-x grid gap-px py-24 md:grid-cols-2 lg:py-32">
        <div class="md:pr-10">
            <x-eyebrow class="text-brass">Printed layer by layer</x-eyebrow>
            <h2 class="display mt-8 max-w-lg text-display-3" data-split>From CAD model <em>to finished part.</em></h2>
            <p class="mt-8 max-w-md leading-relaxed text-bone/60" data-reveal>Every piece begins as a 3D model, prepared for printing and built layer by layer on our FDM print farm, with painting available for selected parts.</p>
        </div>
        <div class="mt-12 grid grid-cols-2 gap-4 md:mt-0">
            <figure data-reveal>
                <div class="media-frame aspect-[4/5]" data-reveal-image><img src="{{ asset($product['images'][2]) }}" alt="Digital model wireframe" width="1200" height="1500" loading="lazy"></div>
                <figcaption class="mono mt-3 text-bone/45">01 · Digital model</figcaption>
            </figure>
            <figure class="mt-16" data-reveal>
                <div class="media-frame aspect-[4/5]" data-reveal-image><img src="{{ asset($product['images'][0]) }}" alt="Finished sculpture" width="1200" height="1500" loading="lazy"></div>
                <figcaption class="mono mt-3 text-bone/45">02 · Finished piece</figcaption>
            </figure>
        </div>
    </div>
</section>

{{-- Related products --}}
<section class="section overflow-x-clip bg-paper" data-slider="products">
    <div class="container-x">
        <div class="flex items-end justify-between gap-6">
            <h2 class="display text-display-3" data-split>You may <em>also like</em></h2>
            <div class="flex shrink-0 gap-2">
                <button type="button" data-prev class="icon-btn ring-1 ring-ink/15 [&.is-disabled]:pointer-events-none [&.is-disabled]:opacity-30" aria-label="Previous"><x-icon name="arrow-left" /></button>
                <button type="button" data-next class="icon-btn ring-1 ring-ink/15 [&.is-disabled]:pointer-events-none [&.is-disabled]:opacity-30" aria-label="Next"><x-icon name="arrow-right" /></button>
            </div>
        </div>
        <div class="swiper mt-12">
            <div class="swiper-wrapper">
                @foreach ($related as $item)
                    <div class="swiper-slide"><x-product-card :product="$item" /></div>
                @endforeach
            </div>
        </div>
        <div class="slider-progress mt-12 text-ink"><span></span></div>
    </div>
</section>

@endsection
