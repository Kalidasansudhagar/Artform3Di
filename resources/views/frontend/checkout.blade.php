@extends('layouts.app')

@section('title', 'Checkout')
@section('description', 'Place your ARTFORM 3Di order.')
@section('header_theme', 'light')
@section('robots', 'noindex')

@php
    $fields = ['full_name', 'phone', 'line1', 'line2', 'city', 'state', 'postcode'];
    $form = collect($fields)->mapWithKeys(fn ($f) => [$f => old($f, $address[$f] ?? '')])->all();
    // Saved addresses to pick from (default first); the picked one fills the form below.
    $picks = collect($savedAddresses ?? [])->map(fn ($a) => collect($fields)->mapWithKeys(fn ($f) => [$f => (string) ($a[$f] ?? '')])->all() + ['id' => $a['id'], 'label' => (string) ($a['label'] ?? '')])->values();
    $pickedId = old('full_name') === null ? ($picks->first()['id'] ?? '') : (string) ($picks->first(fn ($a) => collect($fields)->every(fn ($f) => $a[$f] === (string) old($f, '')))['id'] ?? '');
    $errorList = collect($errors->toArray())->map(fn ($m) => $m[0])->all();
@endphp

@section('content')
<section class="bg-paper pt-[calc(var(--header-h)+4rem)] pb-24 lg:pb-32">
    <div class="container-x">
        <div class="border-b border-ink/10 pb-12">
            <a href="{{ route('cart.index') }}" class="inline-flex items-center gap-2 text-sm text-ink/60 transition hover:text-ink"><x-icon name="arrow-left" /> Back to bag</a>
            <h1 class="display mt-6 text-display-2">Check<em>out.</em></h1>
        </div>

        <form method="POST" action="{{ route('checkout.store') }}" novalidate class="mt-12 grid gap-12 lg:grid-cols-12 lg:gap-16"
              x-data="{ form: @js($form), errors: @js($errorList), showPassword: false, picked: @js($pickedId), pick(a) { this.picked = a.id; const { id, label, ...fields } = a; this.form = { ...this.form, ...fields }; this.errors = {} }, payment: @js(old('payment_method', array_key_first($methods))), sending: false,
                shipping: @js($shippingQuote), subtotal: @js($subtotal), quoting: false, quoteTimer: null,
                money(v) { return '₹' + new Intl.NumberFormat('en-IN').format(v) },
                requote() {
                    clearTimeout(this.quoteTimer);
                    this.quoteTimer = setTimeout(async () => {
                        this.quoting = true;
                        try {
                            const res = await fetch(@js(route('checkout.quote')), { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }, body: JSON.stringify({ postcode: this.form.postcode, city: this.form.city, state: this.form.state }) });
                            if (res.ok) { const q = await res.json(); this.shipping = q; this.subtotal = q.subtotal }
                        } catch (e) {} finally { this.quoting = false }
                    }, 350);
                } }"
              x-init="$watch(() => [form.postcode, form.city, form.state].join('|'), () => requote())"
              @submit="sending = true">
            @csrf

            <div class="space-y-14 lg:col-span-7">
                <fieldset>
                    <legend class="display text-3xl">Delivery address</legend>
                    @if ($picks->isNotEmpty())
                        <div class="mt-6 grid gap-3 sm:grid-cols-2" role="radiogroup" aria-label="Saved addresses">
                            @foreach ($picks as $i => $pick)
                                <button type="button" role="radio" :aria-checked="picked === @js($pick['id'])" @click="pick(@js($pick))"
                                        :class="picked === @js($pick['id']) ? 'border-ink bg-white/70' : 'border-ink/10 hover:border-ink/30'"
                                        class="flex items-start gap-3 border p-4 text-left text-sm transition">
                                    <span class="mt-0.5 flex size-4 shrink-0 items-center justify-center rounded-full border border-ink/40">
                                        <span x-show="picked === @js($pick['id'])" class="size-2 rounded-full bg-ink"></span>
                                    </span>
                                    <span class="min-w-0">
                                        <span class="block font-semibold">{{ $pick['label'] !== '' ? $pick['label'] : $pick['full_name'] }}@if ($i === 0) <span class="ml-1 text-xs font-normal text-smoke">(default)</span>@endif</span>
                                        <span class="mt-1 block text-ink/60">{{ $pick['line1'] }}, {{ $pick['city'] }} {{ $pick['postcode'] }}</span>
                                    </span>
                                </button>
                            @endforeach
                            <button type="button" @click="picked = 'new'; form = { ...form, line1: '', line2: '', city: '', state: '', postcode: '' }; $nextTick(() => document.getElementById('line1')?.focus())"
                                    :class="picked === 'new' ? 'border-ink bg-white/70' : 'border-dashed border-ink/20 hover:border-ink/40'"
                                    class="flex items-center gap-3 border p-4 text-left text-sm font-medium text-ink/70 transition">
                                <x-icon name="plus" /> Deliver to a new address
                            </button>
                        </div>
                    @endif
                    <div class="mt-8 grid gap-x-10 gap-y-8 sm:grid-cols-2">
                        <x-form-field name="full_name" label="Full name" autocomplete="name" />
                        <x-form-field name="phone" label="Phone" type="tel" autocomplete="tel" />
                        <x-form-field name="line1" label="Address line 1" autocomplete="address-line1" class="sm:col-span-2" />
                        <x-form-field name="line2" label="Address line 2 (optional)" autocomplete="address-line2" class="sm:col-span-2" />
                        <x-form-field name="city" label="City" autocomplete="address-level2" />
                        <x-form-field name="state" label="State" autocomplete="address-level1" :options="\App\Support\IndianStates::ALL" />
                        <x-form-field name="postcode" label="PIN code" autocomplete="postal-code" />
                    </div>
                    <p class="mt-6 text-xs text-smoke">Order updates go to {{ auth()->user()->email }}. New addresses are saved to your account for next time.</p>
                </fieldset>

                <fieldset>
                    <legend class="display text-3xl">Payment</legend>
                    <p class="mt-3 text-sm leading-relaxed text-ink/60">Online payments are processed securely by Razorpay — we never see your card or bank details.</p>
                    <div class="mt-6 grid gap-3">
                        @foreach ($methods as $key => $label)
                            <label class="flex cursor-pointer items-center gap-4 p-5 ring-1 transition" :class="payment === '{{ $key }}' ? 'ring-ink' : 'ring-ink/15 hover:ring-ink/40'">
                                <input type="radio" name="payment_method" value="{{ $key }}" x-model="payment" class="h-4 w-4 accent-ink">
                                <span class="text-sm font-medium">{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('payment_method')<p class="field-error">{{ $message }}</p>@enderror
                </fieldset>

                <div>
                    <label class="field" for="notes">
                        <textarea id="notes" name="notes" rows="3" placeholder=" " class="field-input peer resize-none">{{ old('notes') }}</textarea>
                        <span class="field-label">Order notes — finish, colour or delivery instructions (optional)</span>
                    </label>
                </div>
            </div>

            <aside class="lg:col-span-5">
                <div class="bg-bone p-6 sm:p-8 lg:sticky lg:top-[calc(var(--header-h)+2rem)]">
                    <h2 class="display text-3xl">Your order</h2>
                    <ul class="mt-6 divide-y divide-ink/10 border-y border-ink/10">
                        @foreach ($items as $line)
                            <li class="flex items-center gap-4 py-4">
                                <span class="media-frame relative block aspect-[4/5] w-14 shrink-0">
                                    <img src="{{ asset($line['product']['image']) }}" alt="" width="1200" height="1500" class="absolute inset-0 h-full w-full object-cover" loading="lazy">
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-semibold">{{ $line['product']['name'] }}</p>
                                        @if ($line['options'])<p class="truncate text-xs text-ink/70">{{ implode(' · ', $line['options']) }}</p>@endif
                                    <p class="text-xs text-ink/60">Qty {{ $line['quantity'] }} × {{ \App\Models\Order::money($line['unit_price']) }}</p>
                                </div>
                                <p class="text-sm tabular-nums">{{ \App\Models\Order::money($line['line_total']) }}</p>
                            </li>
                        @endforeach
                    </ul>
                    <dl class="mt-2 text-sm">
                        <div class="flex justify-between gap-6 py-3"><dt class="text-ink/60">Subtotal</dt><dd class="tabular-nums">{{ \App\Models\Order::money($subtotal) }}</dd></div>
                        <div class="flex justify-between gap-6 py-3" aria-live="polite">
                            <dt class="text-ink/60">Shipping<span x-show="shipping.region && shipping.region !== 'Standard'" x-text="' · ' + shipping.region" class="text-ink/45"></span></dt>
                            <dd class="text-right transition-opacity" :class="quoting && 'opacity-40'" x-text="shipping.label">{{ $shippingQuote['label'] }}</dd>
                        </div>
                    </dl>
                    <div class="mt-3 flex items-baseline justify-between gap-6 border-t border-ink/10 pt-5">
                        <p class="font-semibold">Total</p>
                        <p class="display text-3xl tabular-nums" x-text="money(subtotal + shipping.charge)">{{ \App\Models\Order::money($subtotal + $shippingQuote['charge']) }}</p>
                    </div>
                    @if ($estimate = \App\Support\Shipping::estimate())<p class="mt-3 flex items-center gap-2 text-xs text-ink/60"><x-icon name="truck" /> {{ $estimate }}</p>@endif
                    <p class="mt-6 text-xs leading-relaxed text-ink/55">By placing this order you agree to our <a href="{{ route('policy', 'terms-and-conditions') }}" class="underline">Terms</a>, <a href="{{ route('policy', 'shipping-delivery-policy') }}" class="underline">Shipping</a> and <a href="{{ route('policy', 'cancellation-refund-policy') }}" class="underline">Cancellation &amp; Refund</a> policies.</p>
                    <button type="submit" class="btn btn-dark btn-lg mt-6 w-full" :disabled="sending">
                        <span x-text="sending ? 'Placing order…' : (payment === 'razorpay' ? 'Continue to payment' : 'Place order')">Place order</span>
                        <span class="btn-icon"><x-icon name="arrow-right" /></span>
                    </button>
                </div>
            </aside>
        </form>
    </div>
</section>
@endsection
