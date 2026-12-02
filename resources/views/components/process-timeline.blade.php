{{-- Horizontal timeline on desktop, vertical rail on mobile. The rail fills on scroll. --}}
@props(['tone' => 'light'])

@php
    // How It Works — the five steps from the client brief.
    $steps = [
        ['n' => '01', 'title' => 'Share your idea', 'text' => 'Send your idea, design, drawing, photo, sample or 3D file, with the intended use and quantity.', 'image' => 'assets/images/process/concept.svg'],
        ['n' => '02', 'title' => 'Receive a quotation', 'text' => 'We review feasibility, material and design work, then send a quotation with price and lead time.', 'image' => 'assets/images/process/modelling.svg'],
        ['n' => '03', 'title' => 'Approve design & quote', 'text' => 'You approve the design and quotation before we start — nothing is produced without approval.', 'image' => 'assets/images/process/printing.svg'],
        ['n' => '04', 'title' => 'Manufacturing & inspection', 'text' => 'Your parts are printed, finished where agreed and inspected before dispatch.', 'image' => 'assets/images/process/final.svg'],
        ['n' => '05', 'title' => 'Dispatch & delivery', 'text' => 'We pack and dispatch your order across India, or you can collect it from our studio.', 'image' => 'assets/images/facility/print-farm.svg'],
    ];
    $dark = $tone === 'dark';
@endphp

<div data-rail-scope {{ $attributes->class('relative') }}>
    {{-- Rail --}}
    <div data-rail aria-hidden="true" @class([
        'absolute top-2 bottom-2 left-[7px] w-px lg:top-[7px] lg:right-0 lg:bottom-auto lg:left-0 lg:h-px lg:w-full',
        'bg-ink/15' => ! $dark, 'bg-bone/15' => $dark,
    ])>
        <span data-rail-fill class="absolute inset-0 origin-top bg-brass lg:origin-left"></span>
    </div>

    <ol class="relative grid gap-14 lg:grid-cols-5 lg:gap-8">
        @foreach ($steps as $step)
            <li class="relative pl-12 lg:pt-14 lg:pl-0" data-reveal>
                <span aria-hidden="true" @class(['absolute top-1 left-0 h-[15px] w-[15px] rounded-full border-2 border-brass lg:top-0', 'bg-paper' => ! $dark, 'bg-ink' => $dark])></span>
                <p class="numeral text-7xl text-brass">{{ $step['n'] }}</p>
                <h3 class="display mt-5 text-3xl lg:text-[1.75rem] lg:leading-tight">{{ $step['title'] }}</h3>
                <p @class(['mt-3 max-w-xs leading-relaxed', 'text-ink/65' => ! $dark, 'text-bone/60' => $dark])>{{ $step['text'] }}</p>
                <div class="media-frame mt-7 aspect-[9/7] max-w-sm" data-reveal-image>
                    <img src="{{ asset($step['image']) }}" alt="{{ $step['title'] }}" width="900" height="700" loading="lazy" decoding="async">
                </div>
            </li>
        @endforeach
    </ol>
</div>
