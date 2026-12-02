@extends('layouts.app')

@section('title_full', '3D Printing & Product Development Services in Chennai')
@section('description', '3D printing, CAD/CAM designing, rapid prototyping, reverse engineering, engineering projects, custom manufacturing, miniatures, sculptures and corporate gifting by Artform 3Di, Sholinganallur, Chennai.')
@section('header_theme', 'dark')

@section('content')

{{-- Hero --}}
<section class="relative isolate flex min-h-[88svh] items-end overflow-hidden bg-ink text-bone">
    <img src="{{ asset('assets/images/services/hero.svg') }}" alt="" width="1920" height="1100" fetchpriority="high"
         class="absolute inset-0 -z-10 h-full w-full scale-110 object-cover" data-parallax="0.1">
    <div class="absolute inset-0 -z-10 bg-gradient-to-t from-ink via-ink/40 to-ink/30"></div>

    <div class="container-x pt-[calc(var(--header-h)+4rem)] pb-16 lg:pb-24">
        <div class="grid gap-10 lg:grid-cols-12 lg:items-end">
            <div class="lg:col-span-8">
                <x-eyebrow class="text-brass-soft" data-reveal>Our Services</x-eyebrow>
                <h1 class="display mt-8 text-display-1" data-split data-split-immediate data-delay="0.3">Precision in <em class="text-brass-soft">every layer.</em></h1>
            </div>
            <div class="lg:col-span-4" data-reveal data-delay="0.8">
                <p class="leading-relaxed text-bone/70">3D printing, product development and custom manufacturing for businesses, institutions, professionals and individuals — from a single prototype to production batches.</p>
                <x-button href="#services-list" variant="light" class="mt-8" icon="arrow-down" data-no-transition>View all services</x-button>
            </div>
        </div>
    </div>
</section>

{{-- Introduction --}}
<section class="section bg-paper">
    <div class="container-x grid gap-12 lg:grid-cols-12">
        <x-eyebrow number="00" class="text-smoke lg:col-span-3">Introduction</x-eyebrow>
        <div class="lg:col-span-9">
            <p class="display text-display-4 leading-snug md:text-display-3" data-split>
                Whether you are developing a new product, recreating a broken component or building an enclosure, we work with you to find a <em>practical design and manufacturing approach.</em>
            </p>
            <div class="mt-14 grid gap-8 border-t border-ink/10 pt-10 text-ink/65 sm:grid-cols-3" data-reveal>
                @foreach ([['layers', config('artform.capability.machines').' 3D printers', 'Build volumes from '.config('artform.capability.build_volume').'.'], ['pen-tool', 'In-house CAD design', 'Dedicated design support using SolidWorks and Fusion 360.'], ['sparkles', 'Painting & finishing', 'Painting for selected printed parts, quoted separately.']] as [$icon, $title, $text])
                    <div>
                        <x-icon :name="$icon" class="text-2xl text-brass" />
                        <h3 class="mt-4 font-semibold text-ink">{{ $title }}</h3>
                        <p class="mt-2 text-[15px] leading-relaxed">{{ $text }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>

{{-- The eight services, as large alternating editorial splits --}}
<section id="services-list" class="scroll-mt-24 bg-paper pb-12 lg:pb-24">
    <div class="container-x space-y-28 lg:space-y-40">
        @foreach (array_values($services) as $i => $service)
            <article id="{{ $service['slug'] }}" class="grid scroll-mt-28 gap-10 lg:grid-cols-12 lg:items-center lg:gap-16">
                <div @class(['relative lg:col-span-7', 'lg:order-2' => $i % 2])>
                    <a href="{{ $service['url'] }}" class="media-frame block aspect-[7/5]" data-reveal-image>
                        <img src="{{ asset($service['image']) }}" alt="{{ $service['title'] }}" width="1400" height="1000" loading="lazy" decoding="async">
                    </a>
                    <span aria-hidden="true" @class(['numeral absolute -top-10 text-[7rem] text-brass lg:-top-16 lg:text-[11rem]', '-left-2 lg:-left-8' => ! ($i % 2), '-right-2 lg:-right-8' => $i % 2])>{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                </div>
                <div @class(['lg:col-span-5', 'lg:order-1' => $i % 2])>
                    <p class="mono text-smoke" data-reveal>Service {{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</p>
                    <h2 class="display mt-5 text-display-3" data-split>{{ $service['title'] }}</h2>
                    <p class="lead mt-6 text-ink/70" data-reveal>{{ $service['summary'] }}</p>
                    <ul class="mt-10 border-t border-ink/10" data-reveal>
                        @foreach ($service['points'] as $point)
                            <li class="flex items-center gap-4 border-b border-ink/10 py-4 text-[15px]"><x-icon name="check" class="text-brass" />{{ $point }}</li>
                        @endforeach
                    </ul>
                    <div class="mt-10 flex flex-wrap items-center gap-x-8 gap-y-4" data-reveal>
                        <x-button :href="route('contact', ['type' => $service['enquiry']]).'#enquiry'" variant="dark" size="sm">Enquire now</x-button>
                        <a href="{{ $service['url'] }}" class="link-line is-static text-sm font-semibold tracking-[0.12em] uppercase">Learn more <x-icon name="arrow-right" /></a>
                    </div>
                </div>
            </article>
        @endforeach
    </div>
</section>

{{-- Corporate & bulk orders --}}
<section class="bg-paper pb-24 lg:pb-32">
    <div class="container-x">
        <a href="{{ route('corporate') }}" class="group flex flex-col gap-6 border-y border-ink/10 py-10 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="mono text-smoke">For businesses &amp; institutions</p>
                <p class="display mt-3 text-display-4">Corporate &amp; <em>Bulk Orders</em></p>
            </div>
            <span class="inline-flex items-center gap-3 text-sm font-semibold tracking-[0.12em] uppercase">Learn more <x-icon name="arrow-right" class="transition group-hover:translate-x-1" /></span>
        </a>
    </div>
</section>

{{-- Materials --}}
<x-materials-table />

{{-- Manufacturing process --}}
<section class="section bg-bone">
    <div class="container-x">
        <div class="mb-20 max-w-2xl lg:mb-24">
            <x-eyebrow class="text-smoke">How It Works</x-eyebrow>
            <h2 class="display mt-8 text-display-2" data-split>From requirement <em>to handover.</em></h2>
        </div>
        <x-process-timeline />
    </div>
</section>

{{-- Project showcase --}}
<section class="section overflow-x-clip bg-paper" data-slider="projects">
    <div class="container-x">
        <div class="flex flex-col gap-8 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <x-eyebrow class="text-smoke">Projects</x-eyebrow>
                <h2 class="display mt-8 text-display-2" data-split>Made in <em>Sholinganallur.</em></h2>
            </div>
            <div class="flex gap-2">
                <button type="button" data-prev class="icon-btn ring-1 ring-ink/15 [&.is-disabled]:pointer-events-none [&.is-disabled]:opacity-30" aria-label="Previous"><x-icon name="arrow-left" /></button>
                <button type="button" data-next class="icon-btn ring-1 ring-ink/15 [&.is-disabled]:pointer-events-none [&.is-disabled]:opacity-30" aria-label="Next"><x-icon name="arrow-right" /></button>
            </div>
        </div>
        <div class="swiper mt-14" data-reveal>
            <div class="swiper-wrapper">
                @foreach ($projects as $project)
                    <a href="{{ $project['url'] }}" class="swiper-slide group block">
                        <div class="media-frame aspect-[7/5]">
                            <img src="{{ asset($project['image']) }}" alt="{{ $project['title'] }}" width="1400" height="1000" loading="lazy" decoding="async" class="transition-transform duration-[1400ms] ease-[var(--ease-expo)] group-hover:scale-105">
                        </div>
                        <figcaption class="mt-6 flex items-baseline justify-between gap-6">
                            <span class="display text-3xl">{{ $project['title'] }}</span>
                            <span class="mono shrink-0 text-smoke">{{ $project['category'] }}</span>
                        </figcaption>
                    </a>
                @endforeach
            </div>
        </div>
        <div class="slider-progress mt-12 text-ink"><span></span></div>
    </div>
</section>

<x-contact-cta tone="dark" eyebrow="Your project" heading="Request a <em>quote.</em>" text="Share an STL, STEP or other CAD file, a drawing or a sample — we’ll confirm scope, material, quantity, lead time and price before starting." />

@endsection
