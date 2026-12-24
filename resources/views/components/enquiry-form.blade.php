{{--
    Quote / enquiry form (contactForm in alpine.js → POST /enquiries, saved to Admin → Enquiries
    and emailed to the business). "short" shows the essentials only (homepage);
    the full form adds company, quantity, dimensions, material, timeline and file upload.
--}}
@props(['short' => false, 'product' => null, 'type' => null, 'idPrefix' => 'enq-'])

@php
    $phone = config('artform.contact.phone');
    $whatsapp = \App\Support\Contact::whatsappUrl();
    $types = \App\Support\Services::ENQUIRY_TYPES;
    $defaults = [
        'subject' => in_array($type, $types, true) ? $type : ($product ? 'Product Customisation' : ''),
        'message' => $product ? "I'd like to enquire about customising “{$product['name']}”." : '',
        'product' => $product['slug'] ?? '',
    ];
@endphp

<div x-data="contactForm(@js($defaults))" @if (\App\Support\Recaptcha::enabled()) data-recaptcha="{{ \App\Support\Recaptcha::siteKey() }}" @endif {{ $attributes }}>
    <div x-show="!submitted">
        <form class="grid gap-x-10 gap-y-9 sm:grid-cols-2" novalidate @submit.prevent="submit">
            @if ($product)
                <div class="flex items-center gap-4 bg-bone p-4 sm:col-span-2">
                    <span class="media-frame relative block aspect-[4/5] w-12 shrink-0"><img src="{{ asset($product['image']) }}" alt="" class="absolute inset-0 h-full w-full object-cover" width="1200" height="1500"></span>
                    <p class="text-sm"><span class="text-smoke">Enquiring about</span><br><span class="font-semibold">{{ $product['name'] }}</span></p>
                </div>
            @endif

            @foreach (array_filter([
                ['name', 'Your name', 'text', 'name', true],
                $short ? null : ['company', 'Company / organisation (optional)', 'text', 'organization', true],
                ['email', 'Email address', 'email', 'email', false],
                ['phone', 'Phone / WhatsApp', 'tel', 'tel', false],
            ]) as [$field, $label, $inputType, $autocomplete, $wide])
                <div @class(['sm:col-span-2' => $wide && $short])>
                    <label class="field" for="{{ $idPrefix.$field }}">
                        <input id="{{ $idPrefix.$field }}" type="{{ $inputType }}" name="{{ $field }}" x-model="form.{{ $field }}" placeholder=" " autocomplete="{{ $autocomplete }}"
                               class="field-input peer" :aria-invalid="!!errors.{{ $field }}" aria-describedby="{{ $idPrefix.$field }}-error">
                        <span class="field-label">{{ $label }}</span>
                    </label>
                    <p id="{{ $idPrefix.$field }}-error" class="field-error" x-show="errors.{{ $field }}" x-text="errors.{{ $field }}" x-cloak></p>
                </div>
            @endforeach

            <div class="sm:col-span-2">
                <fieldset>
                    <legend class="mono text-smoke">Enquiry type</legend>
                    <div class="mt-4 flex flex-wrap gap-2">
                        @foreach ($types as $subject)
                            <label class="cursor-pointer">
                                <input type="radio" name="subject" value="{{ $subject }}" x-model="form.subject" class="peer sr-only">
                                <span class="block rounded-full px-4 py-2.5 text-sm ring-1 ring-ink/15 transition peer-checked:bg-ink peer-checked:text-paper peer-focus-visible:outline peer-focus-visible:outline-brass hover:ring-ink/40">{{ $subject }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
                <p class="field-error" x-show="errors.subject" x-text="errors.subject" x-cloak></p>
            </div>

            <div class="sm:col-span-2">
                <label class="field" for="{{ $idPrefix }}message">
                    <textarea id="{{ $idPrefix }}message" name="message" rows="{{ $short ? 3 : 4 }}" x-model="form.message" placeholder=" " class="field-input peer resize-none" :aria-invalid="!!errors.message" aria-describedby="{{ $idPrefix }}message-error"></textarea>
                    <span class="field-label">Project description</span>
                </label>
                <p id="{{ $idPrefix }}message-error" class="field-error" x-show="errors.message" x-text="errors.message" x-cloak></p>
            </div>

            @unless ($short)
                @foreach ([['quantity', 'Quantity'], ['dimensions', 'Approximate dimensions'], ['material', 'Material preference (optional)'], ['timeline', 'Preferred delivery timeline']] as [$field, $label])
                    <div>
                        <label class="field" for="{{ $idPrefix.$field }}">
                            <input id="{{ $idPrefix.$field }}" type="text" name="{{ $field }}" x-model="form.{{ $field }}" placeholder=" " class="field-input peer" :aria-invalid="!!errors.{{ $field }}">
                            <span class="field-label">{{ $label }}</span>
                        </label>
                        <p class="field-error" x-show="errors.{{ $field }}" x-text="errors.{{ $field }}" x-cloak></p>
                    </div>
                @endforeach

                <div class="sm:col-span-2">
                    <label class="flex cursor-pointer items-start gap-4 border border-dashed border-ink/20 px-5 py-5 transition hover:border-ink/45" for="{{ $idPrefix }}files">
                        <x-icon name="paperclip" class="mt-0.5 text-lg text-brass" />
                        <span class="min-w-0 text-sm">
                            <span class="font-medium">Attach reference images or design files</span>
                            <span class="mt-1 block text-xs text-smoke">JPG, PNG, PDF, STL, STEP, OBJ, 3MF, DXF or ZIP — up to 5 files, 20 MB each.</span>
                            <template x-for="file in files" :key="file.name">
                                <span class="mt-2 block truncate text-xs text-ink/70" x-text="'• ' + file.name"></span>
                            </template>
                        </span>
                        <input id="{{ $idPrefix }}files" type="file" multiple class="sr-only"
                               accept=".jpg,.jpeg,.png,.webp,.pdf,.stl,.step,.stp,.obj,.3mf,.dxf,.zip"
                               @change="files = [...$event.target.files].slice(0, 5)">
                    </label>
                    <p class="field-error" x-show="errors.files" x-text="errors.files" x-cloak></p>
                </div>
            @endunless

            {{-- Honeypot for spam bots; hidden from people and screen readers. --}}
            <input type="text" name="website" x-model="form.website" tabindex="-1" autocomplete="off" aria-hidden="true" class="hidden">

            <div class="flex flex-col gap-6 sm:col-span-2 sm:flex-row sm:items-center sm:justify-between">
                <p class="max-w-xs text-xs leading-relaxed text-smoke" x-show="!failed && !errors.recaptcha">By sending this form you agree to be contacted about your enquiry. See our <a href="{{ route('policy', 'privacy-policy') }}" class="underline">Privacy Policy</a>.
                    @if (\App\Support\Recaptcha::enabled())
                        <span class="mt-1.5 block">Protected by reCAPTCHA — Google <a href="https://policies.google.com/privacy" target="_blank" rel="noopener" class="underline">Privacy</a> &amp; <a href="https://policies.google.com/terms" target="_blank" rel="noopener" class="underline">Terms</a> apply.</span>
                    @endif
                </p>
                <p class="max-w-xs text-xs leading-relaxed text-[#a5503f]" x-show="errors.recaptcha && !failed" x-text="errors.recaptcha" x-cloak></p>
                <p class="max-w-xs text-xs leading-relaxed text-[#a5503f]" x-show="failed" x-cloak>Sorry, your request could not be sent. Please try again{{ $phone ? ', or call / WhatsApp '.$phone : '' }}.</p>
                <button type="submit" class="btn btn-dark btn-lg" :disabled="sending">
                    <span x-text="sending ? 'Sending…' : 'Request a Quote'">Request a Quote</span>
                    <span class="btn-icon"><x-icon name="send" /></span>
                </button>
            </div>
        </form>
    </div>

    <div x-cloak x-show="submitted" x-transition.opacity.duration.700ms class="flex min-h-[40vh] flex-col justify-center">
        <span class="flex h-14 w-14 items-center justify-center rounded-full bg-ink text-xl text-paper"><x-icon name="check" /></span>
        <h2 class="display mt-8 text-display-3">Thank you, <span x-text="form.name.split(' ')[0]"></span>.</h2>
        <p class="mt-6 max-w-md leading-relaxed text-ink/65">Your enquiry has been received and a confirmation has been sent to <span x-text="form.email"></span>. We’ll review it and get back to you.@if ($whatsapp) For a quicker reply, <a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="link-line is-static text-ink">WhatsApp us on {{ $phone }}</a>.@endif</p>
        <button type="button" @click="restart()" class="link-line is-static mt-10 self-start text-sm font-semibold tracking-[0.12em] uppercase">Start a new request <x-icon name="rotate-ccw" /></button>
    </div>
</div>
