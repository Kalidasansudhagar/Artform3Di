{{-- Printing materials (Services and Quality & Materials pages). List only materials currently offered. --}}
@props(['heading' => true])

@php
    $materials = [
        ['PLA', 'Easy to print; suitable where high heat resistance is not required', 'General-purpose prototypes, visual models and decorative parts', '#d8cbb4'],
        ['PETG', 'Balance of toughness, layer bonding and moisture resistance', 'Functional parts', '#8fa0ae'],
        ['ABS', 'Tougher, with higher temperature tolerance than PLA; warping control matters', 'Functional engineering parts', '#5f5a52'],
        ['ASA', 'UV and weather resistant, subject to design and process validation', 'Outdoor-oriented applications', '#b59a6d'],
        ['TPU', 'Flexible; hardness and geometry affect performance', 'Covers, bumpers, grips, seals and compliant parts', '#2a2a2e'],
    ];
@endphp

<section {{ $attributes->class('section bg-ink text-bone') }}>
    <div class="container-x">
        @if ($heading)
            <div class="grid gap-10 lg:grid-cols-12">
                <div class="lg:col-span-5">
                    <x-eyebrow class="text-bone/50">Printing Materials</x-eyebrow>
                    <h2 class="display mt-8 text-display-2" data-split>The right material <em class="text-brass-soft">for the part.</em></h2>
                </div>
                <p class="max-w-md self-end leading-relaxed text-bone/55 lg:col-span-4 lg:col-start-9" data-reveal>No single material suits every application. We recommend one based on the part’s mechanical, thermal, chemical, dimensional and environmental requirements.</p>
            </div>
        @endif

        <div @class(['border-t border-bone/15', 'mt-16' => $heading]) role="table" aria-label="Printing materials">
            <div role="row" class="mono hidden grid-cols-12 gap-6 py-4 text-bone/40 md:grid">
                <span role="columnheader" class="col-span-4">Material</span>
                <span role="columnheader" class="col-span-4">Character</span>
                <span role="columnheader" class="col-span-4">Best for</span>
            </div>
            @foreach ($materials as [$name, $character, $use, $swatch])
                <div role="row" class="group grid gap-2 border-t border-bone/10 py-6 transition-colors duration-500 hover:bg-bone/[0.03] md:grid-cols-12 md:gap-6 md:py-7" data-reveal>
                    <span role="cell" class="flex items-center gap-4 md:col-span-4">
                        <span class="h-3 w-3 rounded-full ring-1 ring-bone/20 transition-transform duration-500 group-hover:scale-[2]" style="background: {{ $swatch }}"></span>
                        <span class="display text-2xl md:text-3xl">{{ $name }}</span>
                    </span>
                    <span role="cell" class="pl-7 text-bone/60 md:col-span-4 md:pl-0">{{ $character }}</span>
                    <span role="cell" class="pl-7 text-bone/60 md:col-span-4 md:pl-0">{{ $use }}</span>
                </div>
            @endforeach
        </div>
        {{ $slot }}
    </div>
</section>
