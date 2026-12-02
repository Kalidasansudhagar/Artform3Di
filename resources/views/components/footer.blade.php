@php
    $mapsUrl = \App\Support\Contact::mapsUrl();
    $whatsapp = \App\Support\Contact::whatsappUrl();
@endphp

<footer class="relative overflow-hidden bg-ink text-bone">
    <div class="container-x pt-24 pb-10 lg:pt-32">
        <div class="grid gap-14 sm:grid-cols-2 lg:grid-cols-12 lg:gap-10">
            <div class="sm:col-span-2 lg:col-span-4">
                <a href="{{ route('home') }}" aria-label="ARTFORM 3Di — home"><x-logo tone="light" size="lg" /></a>
                <p class="mt-8 max-w-sm text-[15px] leading-relaxed text-bone/60">
                    Artform 3Di is a 3D printing, product development and custom manufacturing company in Sholinganallur, Chennai — serving businesses, institutions and individuals.
                </p>
                @if (config('artform.brand.management'))
                    <p class="mt-4 text-sm text-bone/45">{{ config('artform.brand.management') }}</p>
                @endif
                <div class="mt-8 flex flex-wrap gap-2">
                    <x-button :href="route('contact').'#enquiry'" variant="brass" size="sm">Get a Quote</x-button>
                    <x-button :href="route('shop.index')" variant="outline-light" size="sm" icon="shopping-bag">Shop</x-button>
                </div>
            </div>

            <nav class="lg:col-span-2" aria-label="Footer">
                <h2 class="mono text-bone/45">Quick links</h2>
                <ul class="mt-6 space-y-3.5 text-[15px]">
                    <li><a class="link-line" href="{{ route('home') }}">Home</a></li>
                    <li><a class="link-line" href="{{ route('services') }}">Services</a></li>
                    <li><a class="link-line" href="{{ route('shop.index') }}">Shop</a></li>
                    <li><a class="link-line" href="{{ route('projects.index') }}">Projects</a></li>
                    <li><a class="link-line" href="{{ route('about') }}">About Us</a></li>
                    <li><a class="link-line" href="{{ route('facility') }}">Our Facility</a></li>
                    <li><a class="link-line" href="{{ route('quality') }}">Quality &amp; Materials</a></li>
                    <li><a class="link-line" href="{{ route('corporate') }}">Corporate &amp; Bulk Orders</a></li>
                    <li><a class="link-line" href="{{ route('contact') }}">Contact Us</a></li>
                </ul>
            </nav>

            <div class="lg:col-span-2">
                <h2 class="mono text-bone/45">Services</h2>
                <ul class="mt-6 space-y-3.5 text-[15px]">
                    @foreach (\App\Support\Services::all() as $service)
                        <li><a class="link-line" href="{{ $service['url'] }}">{{ $service['short'] }}</a></li>
                    @endforeach
                </ul>
            </div>

            <div class="lg:col-span-2">
                <h2 class="mono text-bone/45">Shop</h2>
                <ul class="mt-6 space-y-3.5 text-[15px]">
                    @foreach (\App\Support\Catalog::collections() as $collection)
                        <li><a class="link-line" href="{{ $collection['url'] }}">{{ $collection['title'] }}</a></li>
                    @endforeach
                </ul>
            </div>

            <div class="lg:col-span-2">
                <h2 class="mono text-bone/45">Contact</h2>
                <ul class="mt-6 space-y-3.5 text-[15px] text-bone/80">
                    <li><x-contact-detail key="phone" label="Phone" /></li>
                    @if ($whatsapp)
                        <li><a class="link-line" href="{{ $whatsapp }}" target="_blank" rel="noopener">WhatsApp us</a></li>
                    @endif
                    <li class="break-words"><x-contact-detail key="email" label="Email" /></li>
                    <li><x-contact-detail key="address" label="Address" /></li>
                    @if ($mapsUrl)
                        <li><a class="link-line" href="{{ $mapsUrl }}" target="_blank" rel="noopener">Google Maps</a></li>
                    @endif
                </ul>
                <x-social-links class="mt-8" />
            </div>
        </div>

        {{-- Oversized wordmark --}}
        <p aria-hidden="true" class="display pointer-events-none mt-24 text-center text-[14vw] leading-[0.8] tracking-[-0.04em] whitespace-nowrap text-bone/[0.06] select-none lg:mt-32">
            ARTFORM <em class="text-brass/20">3Di</em>
        </p>

        <nav class="mt-10 flex flex-wrap gap-x-6 gap-y-2 border-t border-bone/10 pt-8 text-xs text-bone/55" aria-label="Policies">
            @foreach (\App\Support\Policies::PAGES as $page)
                <a class="transition hover:text-bone" href="{{ route('policy', $page['slug']) }}">{{ $page['title'] }}</a>
            @endforeach
        </nav>

        <div class="mt-6 flex flex-col gap-4 text-xs text-bone/45 sm:flex-row sm:items-center sm:justify-between">
            <p>&copy; {{ now()->year }} Artform 3Di. All rights reserved.</p>
            <p class="mono">Where design meets technology</p>
            <a href="#main" class="inline-flex items-center gap-2 transition hover:text-bone" data-no-transition>Back to top <x-icon name="arrow-up" /></a>
        </div>
    </div>
</footer>
