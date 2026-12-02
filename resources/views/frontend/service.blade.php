@extends('layouts.app')

@section('title_full', $service['seo_title'].' | Artform 3Di')
@section('description', $service['summary'].' Artform 3Di, Sholinganallur, Chennai.')
@section('header_theme', 'dark')

@section('content')
<x-schema.breadcrumbs :items="[['Services', route('services')], [$service['title'], $service['url']]]" />

{{-- Hero --}}
<section class="relative isolate flex min-h-[72svh] items-end overflow-hidden bg-ink text-bone">
    <img src="{{ asset($service['image']) }}" alt="" width="1400" height="1000" fetchpriority="high"
         class="absolute inset-0 -z-10 h-full w-full scale-110 object-cover" data-parallax="0.1">
    <div class="absolute inset-0 -z-10 bg-gradient-to-t from-ink via-ink/50 to-ink/40"></div>

    <div class="container-x pt-[calc(var(--header-h)+4rem)] pb-16 lg:pb-24">
        <nav aria-label="Breadcrumb" class="mono flex flex-wrap gap-x-2 text-bone/50" data-reveal>
            <a href="{{ route('home') }}" class="hover:text-bone">Home</a><span>/</span>
            <a href="{{ route('services') }}" class="hover:text-bone">Services</a><span>/</span>
            <span class="text-bone">{{ $service['short'] }}</span>
        </nav>
        <div class="mt-8 grid gap-10 lg:grid-cols-12 lg:items-end">
            <h1 class="display text-display-1 lg:col-span-8" data-split data-split-immediate data-delay="0.3">{{ $service['title'] }}</h1>
            <div class="lg:col-span-4" data-reveal data-delay="0.8">
                <p class="leading-relaxed text-bone/70">{{ $service['summary'] }}</p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <x-button :href="route('contact', ['type' => $service['enquiry']]).'#enquiry'" variant="light">Enquire now</x-button>
                    @if ($whatsapp = \App\Support\Contact::whatsappUrl())
                        <x-button :href="$whatsapp" target="_blank" rel="noopener" variant="outline-light" icon="message-circle">WhatsApp</x-button>
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>

{{-- Details --}}
<section class="section bg-paper">
    <div class="container-x grid gap-16 lg:grid-cols-12 lg:gap-10">
        <div class="lg:col-span-6">
            <x-eyebrow class="text-smoke">What we offer</x-eyebrow>
            <p class="display mt-8 text-display-4 leading-snug" data-reveal>{{ $service['intro'] }}</p>
            <ul class="mt-12 border-t border-ink/10" data-reveal>
                @foreach ($service['points'] as $point)
                    <li class="flex items-center gap-4 border-b border-ink/10 py-4 text-[15px]"><x-icon name="check" class="text-brass" />{{ $point }}</li>
                @endforeach
            </ul>
            @isset($service['note'])
                <p class="mt-6 text-sm leading-relaxed text-smoke" data-reveal>{{ $service['note'] }}</p>
            @endisset
            <div class="mt-12 flex flex-wrap items-center gap-x-8 gap-y-4" data-reveal>
                <x-button :href="route('contact', ['type' => $service['enquiry']]).'#enquiry'" variant="dark">Request a quote</x-button>
                <a href="{{ route('facility') }}" class="link-line is-static text-sm font-semibold tracking-[0.12em] uppercase">Our capabilities <x-icon name="arrow-right" /></a>
            </div>
        </div>
        <div class="lg:col-span-5 lg:col-start-8">
            <div class="media-frame aspect-[10/13]" data-reveal-image>
                <img src="{{ asset($service['image']) }}" alt="{{ $service['title'] }} at Artform 3Di" width="1400" height="1000" loading="lazy" decoding="async">
            </div>
        </div>
    </div>
</section>

{{-- Related projects --}}
@if ($projects->isNotEmpty())
    <section class="section bg-bone">
        <div class="container-x">
            <div class="flex flex-col gap-8 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <x-eyebrow class="text-smoke">Projects</x-eyebrow>
                    <h2 class="display mt-8 text-display-3" data-split>Recent <em>work.</em></h2>
                </div>
                <a href="{{ route('projects.index') }}" class="link-line is-static text-sm font-semibold tracking-[0.12em] uppercase">All case studies <x-icon name="arrow-right" /></a>
            </div>
            <div class="mt-14 grid gap-x-8 gap-y-14 md:grid-cols-3">
                @foreach ($projects as $project)
                    <x-project-card :project="$project" />
                @endforeach
            </div>
        </div>
    </section>
@endif

{{-- Other services --}}
<section class="section bg-paper">
    <div class="container-x">
        <x-eyebrow class="text-smoke">More services</x-eyebrow>
        <ul class="mt-10 grid border-t border-ink/10 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($others as $other)
                <li class="border-b border-ink/10 sm:[&:nth-child(odd)]:border-r lg:border-r lg:[&:nth-child(3n)]:border-r-0 sm:max-lg:[&:nth-child(even)]:border-r-0">
                    <a href="{{ $other['url'] }}" class="group flex items-center justify-between gap-6 px-1 py-6 sm:px-6">
                        <span>
                            <span class="display block text-2xl">{{ $other['short'] }}</span>
                            <span class="mt-1 block text-sm text-ink/55">{{ \Illuminate\Support\Str::limit($other['summary'], 70) }}</span>
                        </span>
                        <x-icon name="arrow-up-right" class="shrink-0 text-smoke transition group-hover:rotate-45 group-hover:text-ink" />
                    </a>
                </li>
            @endforeach
        </ul>
    </div>
</section>

<x-contact-cta tone="dark" eyebrow="Your project" heading="Tell us about <em>your project.</em>" text="Share your idea, drawing, sample or 3D file — we’ll confirm scope, material, quantity, lead time and price before starting." />
@endsection
