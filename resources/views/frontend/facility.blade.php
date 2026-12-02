@extends('layouts.app')

@section('title_full', 'Our Facility & Manufacturing Capabilities – Artform 3Di Chennai')
@section('description', 'Artform 3Di’s 3D printing facility in Sholinganallur, Chennai: machines, build volumes, materials, CAD design, production process and quality inspection.')
@section('header_theme', 'light')

@section('content')
<x-schema.breadcrumbs :items="[['Our Facility', route('facility')]]" />

<section class="overflow-x-clip bg-paper pt-[calc(var(--header-h)+5rem)] lg:pt-[calc(var(--header-h)+7rem)]">
    <div class="container-x">
        <x-eyebrow class="text-smoke" data-reveal>Our Facility &amp; Capabilities</x-eyebrow>
        <div class="mt-10 grid gap-8 lg:grid-cols-12 lg:items-end">
            <h1 class="display text-display-1 lg:col-span-8" data-split data-split-immediate data-delay="0.2">An in-house <em>FDM print farm.</em></h1>
            <p class="lead text-ink/70 lg:col-span-4" data-reveal data-delay="0.6">Design, printing, finishing and inspection under one roof in Sholinganallur, Chennai — from individual prototypes to small production batches.</p>
        </div>
    </div>
    <div class="mt-20 lg:mt-28">
        <div class="media-frame aspect-[16/10] w-full sm:aspect-[16/7]" data-reveal-image>
            <img src="{{ asset('assets/images/facility/print-farm.svg') }}" alt="3D printers in the Artform 3Di facility" width="1600" height="1100" loading="eager" decoding="async" class="scale-115" data-parallax="0.12">
        </div>
    </div>
</section>

{{-- Capabilities --}}
<section class="section bg-paper">
    <div class="container-x grid items-start gap-16 lg:grid-cols-12 lg:gap-10">
        <div class="lg:col-span-5">
            <x-eyebrow number="01" class="text-smoke">Manufacturing Capabilities</x-eyebrow>
            <h2 class="display mt-8 text-display-2" data-split>Machines, materials <em>and design support.</em></h2>
            <p class="lead mt-8 text-ink/70" data-reveal>Multiple machines run in parallel, so prototypes and batches move quickly. Every project is reviewed for size, material and capacity before we confirm it.</p>
        </div>
        <x-capability-grid class="lg:col-span-7" />
    </div>
</section>

{{-- Production process --}}
<section class="section bg-bone">
    <div class="container-x">
        <div class="flex flex-col gap-8 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <x-eyebrow number="02" class="text-smoke">Production Process</x-eyebrow>
                <h2 class="display mt-8 text-display-2" data-split>How a part is <em>made.</em></h2>
            </div>
            <p class="max-w-sm leading-relaxed text-ink/65" data-reveal>Each stage is planned around how the part will be used.</p>
        </div>
        <ol class="mt-16 grid gap-px bg-ink/10 md:grid-cols-2 lg:grid-cols-5">
            @foreach ([
                ['Design preparation', 'The CAD model is checked or created, and prepared for printing.'],
                ['Print planning', 'Material, orientation, layer height, infill and supports are chosen for the part.'],
                ['Printing', 'The job runs on a suitable machine; batches are spread across several printers.'],
                ['Post-processing', 'Supports are removed, and finishing or painting is done where agreed.'],
                ['Quality inspection', 'Parts are checked for print quality, key dimensions and finish before dispatch.'],
            ] as $i => [$title, $text])
                <li class="bg-bone p-8" data-reveal>
                    <span class="numeral text-5xl text-brass">0{{ $i + 1 }}</span>
                    <h3 class="display mt-6 text-2xl">{{ $title }}</h3>
                    <p class="mt-3 text-[15px] leading-relaxed text-ink/60">{{ $text }}</p>
                </li>
            @endforeach
        </ol>
    </div>
</section>

{{-- Quality inspection --}}
<section class="section overflow-x-clip bg-paper">
    <div class="container-x grid items-center gap-16 lg:grid-cols-12">
        <div class="lg:col-span-5">
            <div class="media-frame aspect-[10/13]" data-reveal-image>
                <img src="{{ asset('assets/images/facility/inspection.svg') }}" alt="A printed part being inspected" width="1000" height="1300" loading="lazy" decoding="async">
            </div>
        </div>
        <div class="lg:col-span-6 lg:col-start-7">
            <x-eyebrow number="03" class="text-smoke">Quality Inspection</x-eyebrow>
            <h2 class="display mt-8 text-display-2" data-split>Checked before <em>it leaves.</em></h2>
            <p class="lead mt-8 text-ink/70" data-reveal>We inspect printed parts for layer quality, surface defects, key dimensions and fit where a sample or mating part is available. If a part does not meet the agreed requirement, it is reprinted.</p>
            <p class="mt-6 leading-relaxed text-ink/60" data-reveal>Achievable accuracy depends on the geometry, material, size and orientation of each part, so we discuss critical dimensions during the quotation rather than promising a fixed tolerance.</p>
            <div class="mt-10 flex flex-wrap gap-x-8 gap-y-4" data-reveal>
                <a href="{{ route('quality') }}" class="link-line is-static text-sm font-semibold tracking-[0.12em] uppercase">Quality &amp; materials <x-icon name="arrow-right" /></a>
                <a href="{{ route('projects.index') }}" class="link-line is-static text-sm font-semibold tracking-[0.12em] uppercase">See our projects <x-icon name="arrow-right" /></a>
            </div>
        </div>
    </div>
</section>

<x-contact-cta tone="dark" eyebrow="Production" heading="Need prototypes <em>or a batch?</em>" text="Tell us the part, material and quantity — we’ll confirm capacity, lead time and price." />
@endsection
