@extends('layouts.app')

@section('title_full', 'Corporate Gifts & Bulk 3D Printing Orders – Artform 3Di Chennai')
@section('description', 'Corporate gifts, event mementos, branded products, employee gifts, prototypes, functional components and batch manufacturing from Artform 3Di, Chennai.')
@section('header_theme', 'dark')

@section('content')
<x-schema.breadcrumbs :items="[['Services', route('services')], ['Corporate & Bulk Orders', route('corporate')]]" />

<section class="relative isolate flex min-h-[78svh] items-end overflow-hidden bg-ink text-bone">
    <img src="{{ asset('assets/images/facility/corporate.svg') }}" alt="" width="1600" height="1100" fetchpriority="high"
         class="absolute inset-0 -z-10 h-full w-full scale-110 object-cover" data-parallax="0.1">
    <div class="absolute inset-0 -z-10 bg-gradient-to-t from-ink via-ink/50 to-ink/40"></div>
    <div class="container-x pt-[calc(var(--header-h)+4rem)] pb-16 lg:pb-24">
        <div class="grid gap-10 lg:grid-cols-12 lg:items-end">
            <div class="lg:col-span-8">
                <x-eyebrow class="text-brass-soft" data-reveal>Corporate &amp; Bulk Orders</x-eyebrow>
                <h1 class="display mt-8 text-display-1" data-split data-split-immediate data-delay="0.3">Made for your brand, <em class="text-brass-soft">in any quantity.</em></h1>
            </div>
            <div class="lg:col-span-4" data-reveal data-delay="0.8">
                <p class="leading-relaxed text-bone/70">Gifts, mementos, branded products and batch manufacturing for companies, events and institutions — with a sample for approval before production.</p>
                <x-button :href="route('contact', ['type' => 'Corporate Gifting']).'#enquiry'" variant="light" class="mt-8">Request a corporate quote</x-button>
            </div>
        </div>
    </div>
</section>

<section class="section bg-paper">
    <div class="container-x">
        <div class="max-w-2xl">
            <x-eyebrow number="01" class="text-smoke">What we make</x-eyebrow>
            <h2 class="display mt-8 text-display-2" data-split>For businesses <em>and institutions.</em></h2>
        </div>
        <ul class="mt-16 grid gap-px bg-ink/10 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ([
                ['gift', 'Corporate gifts', 'Desk items, keepsakes and gift sets designed around your brand.'],
                ['award', 'Event mementos & awards', 'Trophies, awards and mementos for events, launches and milestones.'],
                ['sparkles', 'Branded products', 'Logo-based products and promotional merchandise.'],
                ['users', 'Employee gifts', 'Personalised gifts for teams, onboarding and recognition.'],
                ['box', 'Prototypes', 'Product prototypes for development, testing and presentations.'],
                ['wrench', 'Functional components', 'Fixtures, enclosures, brackets and replacement parts.'],
                ['layers', 'Batch manufacturing', 'Low-volume production runs on multiple machines.'],
                ['pen-tool', 'Design support', 'CAD design and sample approval before production.'],
            ] as [$icon, $title, $text])
                <li class="bg-paper p-8" data-reveal>
                    <x-icon :name="$icon" class="text-2xl text-brass" />
                    <h3 class="display mt-6 text-2xl">{{ $title }}</h3>
                    <p class="mt-3 text-[15px] leading-relaxed text-ink/60">{{ $text }}</p>
                </li>
            @endforeach
        </ul>
    </div>
</section>

<section class="section bg-bone">
    <div class="container-x grid gap-16 lg:grid-cols-12">
        <div class="lg:col-span-5">
            <x-eyebrow number="02" class="text-smoke">How bulk orders work</x-eyebrow>
            <h2 class="display mt-8 text-display-2" data-split>Sample first, <em>then production.</em></h2>
        </div>
        <ol class="border-t border-ink/10 lg:col-span-6 lg:col-start-7">
            @foreach ([
                'Share the quantity, design or logo, budget and the date you need it by.',
                'We propose a design, material and finish, and send a quotation.',
                'You approve a sample or the final design before production starts.',
                'We produce the batch, inspect it and dispatch it — capacity and lead time are confirmed per project.',
            ] as $i => $text)
                <li class="grid grid-cols-[3rem_1fr] gap-4 border-b border-ink/10 py-6" data-reveal>
                    <span class="font-mono text-xs text-brass">0{{ $i + 1 }}</span>
                    <p class="leading-relaxed text-ink/75">{{ $text }}</p>
                </li>
            @endforeach
        </ol>
    </div>
</section>

@if ($products->isNotEmpty())
    <section class="section bg-paper">
        <div class="container-x">
            <div class="flex flex-col gap-8 sm:flex-row sm:items-end sm:justify-between">
                <h2 class="display text-display-3">Corporate gifts <em>&amp; mementos.</em></h2>
                <a href="{{ route('shop.category', 'corporate-gifts-mementos') }}" class="link-line is-static text-sm font-semibold tracking-[0.12em] uppercase">Shop the collection <x-icon name="arrow-right" /></a>
            </div>
            <div class="mt-14 grid gap-x-6 gap-y-12 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($products as $product)
                    <x-product-card :product="$product" />
                @endforeach
            </div>
        </div>
    </section>
@endif

<x-contact-cta tone="dark" eyebrow="Corporate enquiry" heading="Planning gifts <em>or a batch order?</em>" text="Tell us the quantity, design and deadline — we’ll confirm feasibility, sample, lead time and price." />
@endsection
