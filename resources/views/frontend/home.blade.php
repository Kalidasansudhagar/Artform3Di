@extends('layouts.app')

@section('title_full', 'Artform 3Di – 3D Printing & Custom Manufacturing Chennai')
@section('description', 'Precision 3D printing, CAD/CAM design, rapid prototyping, reverse engineering and custom manufacturing in Chennai — plus 3D printed sculptures, gifts, décor and functional products to buy online.')
@section('header_theme', 'dark')

@php
    $video = config('artform.hero_video');
    $hasVideo = file_exists(public_path($video['desktop']));
    $hasMobileVideo = file_exists(public_path($video['mobile']));
@endphp

@push('head')
    <link rel="preload" as="image" href="{{ asset($video['poster']) }}">
@endpush

@section('content')

{{-- ============================================================= --}}
{{-- 1 · Cinematic hero                                             --}}
{{-- ============================================================= --}}
<section class="relative isolate flex min-h-[100svh] items-end overflow-hidden bg-ink text-bone">
    <div class="absolute inset-0 -z-10">
        <img src="{{ asset($video['poster']) }}" alt="" width="1920" height="1080" class="absolute inset-0 h-full w-full object-cover" fetchpriority="high">

        @if ($hasVideo)
            {{-- Footage brief: nozzle close-up → extrusion → layers forming → orbit → finished sculpture reveal. --}}
            <video data-hero-video class="absolute inset-0 h-full w-full object-cover opacity-0 transition-opacity duration-1000"
                   autoplay muted loop playsinline preload="none" poster="{{ asset($video['poster']) }}"
                   data-src-desktop="{{ asset($video['desktop']) }}"
                   @if ($hasMobileVideo) data-src-mobile="{{ asset($video['mobile']) }}" @endif
                   aria-hidden="true"></video>
        @else
            <canvas data-hero-print class="absolute inset-0 h-full w-full opacity-0 transition-opacity duration-1000" aria-hidden="true"></canvas>
        @endif

        {{-- Overlays keep copy legible over any footage --}}
        <div class="absolute inset-0 bg-gradient-to-t from-ink via-ink/35 to-ink/50"></div>
        <div class="absolute inset-0 bg-gradient-to-r from-ink/80 via-ink/20 to-transparent"></div>
    </div>

    <div class="container-x pt-[calc(var(--header-h)+3rem)] pb-14 sm:pb-20 lg:pb-24">
        <div class="max-w-4xl">
            <p class="mono flex items-center gap-3 text-brass-soft" data-reveal data-delay="0.2">
                <span>3D Printing</span><span class="h-1 w-1 rounded-full bg-current"></span><span>Product Development</span><span class="h-1 w-1 rounded-full bg-current"></span><span>Custom Manufacturing</span>
            </p>
            <h1 class="display mt-6 text-display-1" data-split data-split-immediate data-delay="0.35">
                Where Design <br class="hidden sm:block">Meets <em class="text-brass-soft">Technology.</em>
            </h1>
            <p class="lead mt-8 max-w-xl text-bone/75" data-reveal data-delay="0.9">
                Precision 3D Printing, Product Development &amp; Custom Manufacturing. From engineering prototypes to intricate miniatures, we transform ideas into high-quality physical products.
            </p>
            <div class="mt-10 flex flex-col gap-3 sm:flex-row" data-reveal data-delay="1.05">
                <x-button :href="route('services')" variant="light" size="lg">Explore Our Services</x-button>
                <x-button :href="route('shop.index')" variant="outline-light" size="lg" icon="arrow-right">Explore Products</x-button>
            </div>
        </div>

        <div class="mt-14 flex items-end justify-between border-t border-bone/15 pt-6" data-reveal data-delay="1.2">
            @unless ($hasVideo)
                <p class="mono flex items-center gap-3 text-bone/55">
                    <span class="relative flex h-2 w-2"><span class="absolute inset-0 animate-pulse-ring rounded-full bg-brass"></span><span class="relative h-2 w-2 rounded-full bg-brass"></span></span>
                    <span data-print-status>Printing</span> · <span data-layer-counter class="tabular-nums">Layer 001 / 150</span>
                </p>
            @else
                <p class="mono text-bone/55">{{ config('artform.capability.machines') }} 3D printers · Chennai</p>
            @endunless
            <a href="#services" class="hidden items-center gap-4 text-bone/60 transition hover:text-bone sm:flex" data-no-transition>
                <span class="mono">Scroll</span>
                <span class="relative block h-12 w-px overflow-hidden bg-bone/20"><span class="animate-scroll-cue absolute inset-0 bg-bone"></span></span>
            </a>
        </div>
    </div>
</section>

{{-- ============================================================= --}}
{{-- 2 · Core services                                              --}}
{{-- ============================================================= --}}
<section id="services" class="section scroll-mt-20 bg-paper">
    <div class="container-x">
        <div class="grid gap-10 lg:grid-cols-12">
            <div class="lg:col-span-7">
                <x-eyebrow number="01" class="text-smoke">Our Core Services</x-eyebrow>
                <h2 class="display mt-8 text-display-2" data-split>From Idea <em>to Physical Part.</em></h2>
            </div>
            <p class="max-w-md self-end leading-relaxed text-ink/65 lg:col-span-4 lg:col-start-9" data-reveal>
                One team for design, prototyping and manufacturing — for businesses, institutions, professionals and individuals.
            </p>
        </div>

        {{-- Expanding panels on desktop (two rows of four), stacked visuals on mobile --}}
        <div class="mt-16 space-y-3">
            @foreach (collect($services)->values()->chunk(4) as $row => $chunk)
                <div x-data="{ active: 0 }" class="flex flex-col gap-3 lg:h-[520px] lg:flex-row" data-reveal>
                    @foreach ($chunk->values() as $i => $service)
                        @php $n = $row * 4 + $i + 1; @endphp
                        <a href="{{ $service['url'] }}"
                           @mouseenter="active = {{ $i }}" @focus="active = {{ $i }}"
                           :class="active === {{ $i }} ? 'lg:flex-[2.4]' : 'lg:flex-1'"
                           class="group relative isolate block min-h-[360px] overflow-hidden bg-char text-bone transition-[flex] duration-[900ms] ease-[var(--ease-expo)] sm:min-h-[440px] lg:min-h-0">
                            <img src="{{ asset($service['image']) }}" alt="" width="1400" height="1000" loading="lazy" decoding="async"
                                 class="absolute inset-0 -z-10 h-full w-full object-cover transition-transform duration-[1400ms] ease-[var(--ease-expo)] group-hover:scale-105">
                            <div class="absolute inset-0 -z-10 bg-gradient-to-t from-ink/90 via-ink/30 to-transparent"></div>

                            <div class="flex h-full flex-col justify-between p-7 lg:p-8">
                                <div class="flex items-start justify-between">
                                    <span class="font-mono text-xs text-brass-soft">{{ str_pad($n, 2, '0', STR_PAD_LEFT) }} / 08</span>
                                    <span class="flex h-11 w-11 items-center justify-center rounded-full ring-1 ring-bone/30 transition duration-500 group-hover:bg-bone group-hover:text-ink">
                                        <x-icon name="arrow-up-right" />
                                    </span>
                                </div>
                                <div>
                                    <h3 class="display max-w-[12ch] text-3xl lg:text-4xl">{{ $service['short'] }}</h3>
                                    <p class="mt-4 max-w-md leading-relaxed text-bone/70 transition-opacity duration-700 lg:opacity-0"
                                       :class="active === {{ $i }} && 'lg:opacity-100 lg:delay-200'">{{ $service['summary'] }}</p>
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endforeach
        </div>

        <div class="mt-14 flex justify-center" data-reveal>
            <x-button :href="route('services')" variant="dark" size="lg">Explore Our Services</x-button>
        </div>
    </div>
</section>

{{-- ============================================================= --}}
{{-- 3 · Featured creations & projects                             --}}
{{-- ============================================================= --}}
<section class="section bg-paper">
    <div class="container-x">
        <div class="flex flex-col gap-8 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <x-eyebrow number="02" class="text-smoke">Featured Creations &amp; Projects</x-eyebrow>
                <h2 class="display mt-8 text-display-2" data-split>What We <em>Work On</em></h2>
            </div>
            <div class="flex max-w-sm flex-col gap-6 lg:items-end lg:text-right" data-reveal>
                <p class="leading-relaxed text-ink/65">Sculptures and miniatures, engineering prototypes, functional components, personalised products and corporate mementos.</p>
                <a href="{{ route('projects.index') }}" class="link-line is-static text-sm font-semibold tracking-[0.12em] uppercase">All projects &amp; case studies <x-icon name="arrow-right" /></a>
            </div>
        </div>

        {{-- Editorial grid: varied spans and offsets rather than uniform cards --}}
        @php
            $layout = [
                'lg:col-span-7',
                'lg:col-span-5 lg:mt-40',
                'lg:col-span-4',
                'lg:col-span-4 lg:mt-24',
                'lg:col-span-4',
                'lg:col-span-6 lg:col-start-4 lg:mt-12',
            ];
            $ratios = ['aspect-[7/5]', 'aspect-[4/5]', 'aspect-[4/5]', 'aspect-square', 'aspect-[4/5]', 'aspect-[16/10]'];
        @endphp
        <div class="mt-20 grid gap-x-8 gap-y-16 md:grid-cols-2 lg:grid-cols-12 lg:gap-y-24">
            @foreach ($projects as $i => $project)
                <a href="{{ $project['url'] }}" class="group block {{ $layout[$i] }}">
                    <div class="media-frame {{ $ratios[$i] }}" data-reveal-image>
                        <img src="{{ asset($project['image']) }}" alt="{{ $project['title'] }}" width="1400" height="1000" loading="lazy" decoding="async"
                             class="transition-transform duration-[1400ms] ease-[var(--ease-expo)] group-hover:scale-105">
                    </div>
                    <div class="mt-6 flex items-start justify-between gap-6" data-reveal>
                        <div>
                            <p class="mono text-smoke">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }} — {{ $project['category'] }}</p>
                            <h3 class="display mt-3 text-3xl">{{ $project['title'] }}</h3>
                            <p class="mt-3 max-w-md text-[15px] leading-relaxed text-ink/60">{{ $project['text'] }}</p>
                        </div>
                        <x-icon name="arrow-up-right" class="mt-1 shrink-0 text-xl text-smoke transition duration-500 group-hover:rotate-45 group-hover:text-ink" />
                    </div>
                </a>
            @endforeach
        </div>
    </div>
</section>

{{-- ============================================================= --}}
{{-- 4 · Manufacturing capabilities                                 --}}
{{-- ============================================================= --}}
<section class="section overflow-x-clip bg-bone">
    <div class="container-x grid items-start gap-16 lg:grid-cols-12 lg:gap-10">
        <div class="lg:col-span-5">
            <x-eyebrow number="03" class="text-smoke">Manufacturing Capabilities</x-eyebrow>
            <h2 class="display mt-8 text-display-2" data-split>Built for prototypes <em>and production.</em></h2>
            <p class="lead mt-8 text-ink/70" data-reveal>An in-house FDM print farm with dedicated CAD support in Sholinganallur, Chennai — from a single part to small production batches.</p>
            <a href="{{ route('facility') }}" class="link-line is-static mt-10 text-sm font-semibold tracking-[0.12em] uppercase" data-reveal>Our facility &amp; capabilities <x-icon name="arrow-right" /></a>
        </div>
        <x-capability-grid class="lg:col-span-7" />
    </div>
</section>

{{-- ============================================================= --}}
{{-- 5 · Curated collections                                        --}}
{{-- ============================================================= --}}
<section class="section overflow-x-clip bg-ink text-bone" data-slider="products">
    <div class="container-x">
        <div class="flex flex-col gap-10 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <x-eyebrow number="04" class="text-bone/50">The Shop</x-eyebrow>
                <h2 class="display mt-8 text-display-2" data-split>Curated <em class="text-brass-soft">Collections</em></h2>
            </div>
            <div class="flex max-w-md flex-col gap-6 lg:items-end lg:text-right" data-reveal>
                <p class="leading-relaxed text-bone/60">Ready-to-buy pieces and products made to order — designed and 3D printed in our Chennai studio.</p>
                <a href="{{ route('shop.index') }}" class="link-line is-static text-sm font-semibold tracking-[0.12em] uppercase">Visit the Shop <x-icon name="arrow-right" /></a>
            </div>
        </div>

        <div class="-mx-5 mt-14 flex snap-x snap-mandatory gap-4 overflow-x-auto px-5 pb-2 [scrollbar-width:none] sm:-mx-8 sm:px-8 md:mx-0 md:grid md:grid-cols-3 md:gap-6 md:overflow-visible md:px-0">
            @foreach ($collections as $i => $collection)
                <a href="{{ $collection['url'] }}"
                   class="group relative isolate block aspect-[4/5] w-[78vw] shrink-0 snap-start overflow-hidden bg-char text-left text-bone ring-1 ring-bone/10 sm:w-[46vw] md:w-auto"
                   data-reveal data-delay="{{ ($i % 3) * 0.1 }}">
                    <img src="{{ asset($collection['image']) }}" alt="{{ $collection['title'] }}" width="1200" height="1500" loading="lazy" decoding="async"
                         class="absolute inset-0 -z-10 h-full w-full object-cover transition-transform duration-[1400ms] ease-[var(--ease-expo)] group-hover:scale-105">
                    <span class="absolute inset-0 -z-10 bg-gradient-to-t from-ink/85 via-ink/10 to-transparent"></span>
                    <span class="flex h-full flex-col justify-end p-6 lg:p-8">
                        <span class="mono text-brass-soft">Collection {{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                        <span class="display mt-3 text-3xl lg:text-4xl">{{ $collection['title'] }}</span>
                        <span class="mt-2 max-w-xs text-sm text-bone/65">{{ $collection['text'] }}</span>
                        <span class="mt-6 inline-flex items-center gap-2 text-xs font-semibold tracking-[0.16em] uppercase">Shop the collection <x-icon name="arrow-right" class="transition group-hover:translate-x-1" /></span>
                    </span>
                </a>
            @endforeach
        </div>

        @if ($featured->isNotEmpty())
            <h3 class="mono mt-24 text-bone/50">Featured products</h3>
            <div class="swiper mt-8" data-reveal>
                <div class="swiper-wrapper">
                    @foreach ($featured as $product)
                        <div class="swiper-slide">
                            <x-product-card :product="$product" tone="dark" />
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="mt-14 flex items-center gap-8">
                <div class="slider-progress flex-1 text-bone"><span></span></div>
                <div class="flex gap-2">
                    <button type="button" data-prev class="icon-btn ring-1 ring-bone/20 [&.is-disabled]:pointer-events-none [&.is-disabled]:opacity-30" aria-label="Previous"><x-icon name="arrow-left" /></button>
                    <button type="button" data-next class="icon-btn ring-1 ring-bone/20 [&.is-disabled]:pointer-events-none [&.is-disabled]:opacity-30" aria-label="Next"><x-icon name="arrow-right" /></button>
                </div>
            </div>
        @endif
    </div>
</section>

{{-- ============================================================= --}}
{{-- 6 · Why choose us & how it works                               --}}
{{-- ============================================================= --}}
<section class="section bg-paper">
    <div class="container-x">
        <div class="flex flex-col gap-8 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <x-eyebrow number="05" class="text-smoke">Why Choose Us</x-eyebrow>
                <h2 class="display mt-8 text-display-2" data-split>What we bring to <em>every project.</em></h2>
            </div>
            <p class="max-w-sm leading-relaxed text-ink/65" data-reveal>We listen carefully, understand the problem and explore what can be done — then stay committed to what we promise.</p>
        </div>

        <ol class="mt-16 grid gap-px bg-ink/10 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ([
                ['Quality', 'Every part is checked before it leaves the studio.'],
                ['Precision', 'Print settings, orientation and tolerances chosen for how the part will be used.'],
                ['Design expertise', 'In-house CAD design in SolidWorks and Fusion 360 — not only printing from supplied files.'],
                ['Flexible production', 'From a single prototype to small and bulk batches, subject to project review.'],
                ['Material options', 'Materials recommended for the part’s mechanical, thermal and finish requirements.'],
                ['Customer support', 'Clear quotations, regular updates and support by phone, email and WhatsApp.'],
            ] as $i => [$title, $text])
                <li class="bg-paper p-8 lg:p-10" data-reveal>
                    <span class="numeral text-5xl text-brass">0{{ $i + 1 }}</span>
                    <h3 class="display mt-6 text-3xl">{{ $title }}</h3>
                    <p class="mt-3 leading-relaxed text-ink/60">{{ $text }}</p>
                </li>
            @endforeach
        </ol>

        <div class="mt-28 mb-16 flex flex-col gap-8 lg:mt-36 lg:mb-20 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <p class="mono text-smoke">How It Works</p>
                <h2 class="display mt-6 text-display-3" data-split>From enquiry <em>to delivery.</em></h2>
            </div>
            <p class="max-w-sm leading-relaxed text-ink/65" data-reveal>A clear path from your first message to a finished, checked part.</p>
        </div>
        <x-process-timeline />
    </div>
</section>

{{-- ============================================================= --}}
{{-- 7 · Contact & get a quote                                      --}}
{{-- ============================================================= --}}
<x-quote-section number="06" />

@endsection
