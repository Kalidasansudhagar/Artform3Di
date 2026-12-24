@extends('layouts.app')

@section('title_full', 'Contact Artform 3Di – Chennai')
@section('description', 'Contact Artform 3Di in Sholinganallur, Chennai for 3D printing, CAD design, prototyping, custom manufacturing and corporate gifting quotes.'.(config('artform.contact.phone') ? ' Call or WhatsApp '.config('artform.contact.phone').'.' : ''))
@section('header_theme', 'dark')
@section('header_solid', true)

@php
    // Phone, WhatsApp and address come from Admin → Settings.
    $phone = \App\Support\Contact::phone();
    $whatsapp = \App\Support\Contact::whatsappUrl();
    $address = \App\Support\Contact::address();
@endphp

@section('content')

<section class="grid min-h-[100svh] bg-paper lg:grid-cols-12">
    {{-- Information panel --}}
    <div class="relative flex flex-col justify-between overflow-hidden bg-ink px-5 pt-[calc(var(--header-h)+4rem)] pb-14 text-bone sm:px-8 lg:col-span-5 lg:px-12 lg:pb-16 xl:px-16">
        <svg aria-hidden="true" viewBox="0 0 600 520" class="pointer-events-none absolute -right-40 -bottom-20 w-[640px] opacity-[0.035]" fill="currentColor">
            @for ($i = 0; $i < 26; $i++)
                <rect x="{{ 300 - 11 * ($i + 1) }}" y="{{ 10 + $i * 20 }}" width="{{ 22 * ($i + 1) }}" height="7" rx="3.5" />
            @endfor
        </svg>

        <div class="relative">
            <x-eyebrow class="text-brass" data-reveal>Contact</x-eyebrow>
            <h1 class="display mt-8 text-display-2" data-split data-split-immediate data-delay="0.25">Contact Us &amp; <em class="text-brass-soft">Get a Quote.</em></h1>
            <p class="mt-8 max-w-md leading-relaxed text-bone/60" data-reveal data-delay="0.6">Share your idea, drawing, photograph or 3D file, with the intended application and quantity — you can attach files to the form.@if ($phone) You can also call or WhatsApp us on {{ $phone }} — files can be shared on WhatsApp.@endif</p>
        </div>

        <dl class="relative mt-16 space-y-7 border-t border-bone/10 pt-10" data-reveal data-delay="0.75">
            @foreach (array_filter([['phone', 'Phone / WhatsApp', 'phone'], ['address', 'Studio', 'map-pin'], ['email', 'Email', 'mail'], config('artform.contact.hours') ? ['hours', 'Business hours', 'clock'] : null]) as [$key, $label, $icon])
                <div class="grid grid-cols-[2rem_1fr] gap-3">
                    <x-icon :name="$icon" class="mt-1 text-lg text-brass" />
                    <div>
                        <dt class="mono text-bone/40">{{ $label }}</dt>
                        <dd class="mt-1.5 text-[15px]"><x-contact-detail :key="$key" :label="$label" /></dd>
                    </div>
                </div>
            @endforeach
            @if ($whatsapp)
                <div class="pt-2"><x-button :href="$whatsapp" target="_blank" rel="noopener" variant="brass" size="sm" icon="message-circle">Chat on WhatsApp</x-button></div>
            @endif
            <div class="pt-4">
                <dt class="mono text-bone/40">Follow</dt>
                <dd class="mt-4"><x-social-links /></dd>
            </div>
        </dl>
    </div>

    {{-- Enquiry form: saved to Admin → Enquiries and emailed to the business --}}
    <div id="enquiry" class="scroll-mt-0 px-5 pt-16 pb-20 sm:px-8 lg:col-span-7 lg:px-16 lg:pt-[calc(var(--header-h)+4rem)] xl:px-24">
        <p class="mono text-smoke">Get a quote</p>
        <h2 class="display mt-4 text-display-4">Tell us about your project</h2>
        <x-enquiry-form class="mt-12" :product="$product ?? null" :type="$type ?? null" />
    </div>
</section>

{{-- Studio location: Google Map (Admin → Settings → Contact details), or the drawn map if none is set --}}
@if ($mapEmbed = \App\Support\Contact::mapEmbedUrl())
    <section class="relative bg-bone" aria-label="Map">
        <iframe src="{{ $mapEmbed }}" title="Map: ARTFORM 3Di studio{{ $address ? ', '.$address : '' }}"
                class="block h-[420px] w-full border-0 grayscale-[35%] lg:h-[520px]" loading="lazy" allowfullscreen
                referrerpolicy="strict-origin-when-cross-origin"></iframe>
        <div class="px-5 py-6 sm:px-8 lg:pointer-events-none lg:absolute lg:inset-0 lg:flex lg:items-end lg:p-10">
            <div class="max-w-sm bg-paper p-6 lg:pointer-events-auto lg:p-7 lg:shadow-[0_20px_50px_-20px_rgba(12,12,13,0.35)]">
                <p class="flex items-center gap-2 text-[11px] tracking-[0.2em] text-brass uppercase"><x-icon name="map-pin" /> Studio location</p>
                <p class="mt-3 text-sm leading-relaxed text-ink/70">{{ $address ?: 'Address to be confirmed' }}</p>
                @if ($address)
                    <a href="{{ \App\Support\Contact::mapsUrl() }}" target="_blank" rel="noopener" class="link-line is-static mt-4 text-sm font-semibold">Get directions <x-icon name="arrow-up-right" /></a>
                @endif
            </div>
        </div>
    </section>
@else
<section class="relative h-[420px] overflow-hidden bg-bone lg:h-[520px]" aria-label="Map">
    <svg aria-hidden="true" class="absolute inset-0 h-full w-full text-ink/[0.08]" preserveAspectRatio="xMidYMid slice" viewBox="0 0 1600 520" fill="none" stroke="currentColor">
        <defs><pattern id="map-grid" width="40" height="40" patternUnits="userSpaceOnUse"><path d="M40 0H0V40" stroke-width="1"/></pattern></defs>
        <rect width="1600" height="520" fill="url(#map-grid)" stroke="none"/>
        <path d="M-20 360C200 330 340 410 560 380S900 240 1120 280 1460 210 1640 240" stroke-width="22" class="text-ink/[0.06]" stroke="currentColor"/>
        <path d="M300 -20L420 540M980 -20L860 540M-20 160L1640 120M1240 -20L1320 540" stroke-width="10"/>
        <path d="M120 -20L200 540M640 -20L700 540M-20 460L1640 430" stroke-width="4"/>
    </svg>
    <div class="relative flex h-full flex-col items-center justify-center px-5 text-center">
        <span class="relative flex h-4 w-4"><span class="absolute inset-0 animate-pulse-ring rounded-full bg-brass"></span><span class="relative h-4 w-4 rounded-full border-2 border-paper bg-ink"></span></span>
        <p class="display mt-8 text-3xl">Studio location</p>
        <p class="mt-3 max-w-sm text-sm text-ink/60">{{ $address ?: 'Address to be confirmed' }}</p>
        @if ($address)
            <a href="{{ \App\Support\Contact::mapsUrl() }}" target="_blank" rel="noopener" class="link-line is-static mt-5 text-sm font-semibold">Open in Google Maps <x-icon name="arrow-up-right" /></a>
        @endif
    </div>
</section>
@endif

@endsection
