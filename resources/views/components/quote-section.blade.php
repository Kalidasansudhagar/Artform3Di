{{-- Homepage "Contact & Get a Quote": short enquiry form, WhatsApp, phone and email. --}}
@props(['number' => null])

@php
    $phone = \App\Support\Contact::phone();
    $whatsapp = \App\Support\Contact::whatsappUrl();
    $email = config('artform.contact.email');
@endphp

<section id="quote" class="section scroll-mt-20 bg-bone">
    <div class="container-x grid gap-16 lg:grid-cols-12 lg:gap-10">
        <div class="lg:col-span-5">
            <x-eyebrow :number="$number" class="text-smoke">Contact &amp; Get a Quote</x-eyebrow>
            <h2 class="display mt-8 text-display-2" data-split>Have a part or project <em>in mind?</em></h2>
            <p class="lead mt-8 max-w-md text-ink/70" data-reveal>Tell us what you need — we’ll review feasibility, material and quantity, and send a quotation.</p>

            <ul class="mt-12 space-y-5 border-t border-ink/10 pt-8 text-[15px]" data-reveal>
                @if ($phone)
                    <li class="flex items-center gap-4"><x-icon name="phone" class="text-lg text-brass" /><a href="{{ \App\Support\Contact::phoneUrl() }}" class="link-line">{{ $phone }}</a></li>
                @endif
                @if ($email)
                    <li class="flex items-center gap-4"><x-icon name="mail" class="text-lg text-brass" /><a href="mailto:{{ $email }}" class="link-line break-all">{{ $email }}</a></li>
                @endif
            </ul>

            <div class="mt-10 flex flex-col gap-3 sm:flex-row" data-reveal>
                @if ($whatsapp)
                    <x-button :href="$whatsapp" target="_blank" rel="noopener" variant="dark" icon="message-circle">Chat on WhatsApp</x-button>
                @endif
                <x-button :href="route('contact').'#enquiry'" variant="outline-dark" icon="arrow-right">Detailed quote form</x-button>
            </div>
        </div>

        <div class="lg:col-span-6 lg:col-start-7" data-reveal>
            <x-enquiry-form short id-prefix="home-" />
        </div>
    </div>
</section>
