@extends('layouts.app')

@section('title_full', 'Quality & Materials for 3D Printing – Artform 3Di Chennai')
@section('description', '3D printing materials (PLA, PETG, ABS, ASA, TPU), print technology, layer height, dimensional considerations, infill and strength, and surface finishing at Artform 3Di.')
@section('header_theme', 'light')

@section('content')
<x-schema.breadcrumbs :items="[['Quality & Materials', route('quality')]]" />

<section class="bg-paper pt-[calc(var(--header-h)+5rem)] pb-20 lg:pt-[calc(var(--header-h)+7rem)] lg:pb-28">
    <div class="container-x">
        <x-eyebrow class="text-smoke" data-reveal>Quality &amp; Materials</x-eyebrow>
        <div class="mt-10 grid gap-8 lg:grid-cols-12 lg:items-end">
            <h1 class="display text-display-1 lg:col-span-8" data-split data-split-immediate data-delay="0.2">The right material, <em>the right settings.</em></h1>
            <p class="lead text-ink/70 lg:col-span-4" data-reveal data-delay="0.6">How material, print settings and finishing affect the strength, accuracy and look of a 3D printed part — and how we choose them with you.</p>
        </div>
    </div>
</section>

<x-materials-table />

<section class="section bg-paper">
    <div class="container-x">
        <div class="max-w-2xl">
            <x-eyebrow class="text-smoke">Print considerations</x-eyebrow>
            <h2 class="display mt-8 text-display-2" data-split>What affects <em>quality.</em></h2>
        </div>
        <ol class="mt-16 grid gap-px bg-ink/10 md:grid-cols-2 lg:grid-cols-3">
            @foreach ([
                ['Print technology', 'We use FDM (fused deposition modelling): parts are built layer by layer from thermoplastic filament. It suits prototypes, functional parts and decorative pieces.'],
                ['Layer height', 'Thinner layers give smoother curves and finer detail but take longer to print; thicker layers are faster and suit larger or functional parts.'],
                ['Dimensional considerations', 'Accuracy depends on part size, geometry, material and orientation. Holes, fits and mating surfaces are discussed and, where needed, test-printed before production.'],
                ['Infill & strength', 'Infill density and pattern, wall thickness and print orientation are set for the loads the part will carry, balancing strength, weight and cost.'],
                ['Surface finishing', 'Parts can be supplied as printed, with supports removed and cleaned, or sanded, primed and painted for display pieces — quoted separately.'],
                ['Material selection', 'We recommend a material from the part’s temperature, load, flexibility, outdoor exposure and appearance requirements.'],
            ] as $i => [$title, $text])
                <li class="bg-paper p-8 lg:p-10" data-reveal>
                    <span class="numeral text-5xl text-brass">0{{ $i + 1 }}</span>
                    <h3 class="display mt-6 text-3xl">{{ $title }}</h3>
                    <p class="mt-3 leading-relaxed text-ink/60">{{ $text }}</p>
                </li>
            @endforeach
        </ol>
        <p class="mt-10 max-w-2xl text-sm leading-relaxed text-smoke" data-reveal>We do not publish fixed tolerance guarantees: achievable accuracy is confirmed per part during the quotation. Reproduced parts are not certified or OEM-equivalent; safety-critical parts need engineering validation.</p>
    </div>
</section>

<x-contact-cta tone="light" eyebrow="Not sure?" heading="We’ll help you <em>choose.</em>" text="Tell us how the part will be used — we’ll recommend a material and settings in your quotation." />
@endsection
