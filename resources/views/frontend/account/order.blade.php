@extends('layouts.app')

@section('title', 'Order '.$order->number)
@section('description', 'Your ARTFORM 3Di order.')
@section('header_theme', 'light')
@section('robots', 'noindex')

@section('content')
<section class="bg-paper pt-[calc(var(--header-h)+2rem)] pb-24 sm:pt-[calc(var(--header-h)+4rem)] lg:pb-32">
    <div class="container-x">
        <div class="border-b border-ink/10 pb-12">
            <a href="{{ route('account') }}#orders" class="flex w-fit items-center gap-2 text-sm text-ink/60 transition hover:text-ink"><x-icon name="arrow-left" /> My orders</a>
            @if (session('placed'))
                <p class="eyebrow mt-8 text-smoke">Thank you</p>
                <h1 class="display mt-6 text-display-2">Order <em>placed.</em></h1>
                <p class="mt-6 max-w-xl leading-relaxed text-ink/65">
                    We’ve received order {{ $order->number }}{{ $order->payment_status === 'paid' ? ' and your payment' : '' }}. A confirmation has been sent to {{ $order->customer_email }}. We’ll keep you updated as your order is made and dispatched.
                </p>
            @else
                <p class="eyebrow mt-8 text-smoke">Placed {{ $order->created_at->format('j M Y') }}</p>
                <h1 class="display mt-6 text-display-2">Order <em>{{ $order->number }}</em></h1>
            @endif
        </div>

        <x-order-tracker :order="$order" class="mt-10 max-w-2xl" />

        @if (session('payment_error'))
            <p class="mt-10 flex items-start gap-3 bg-[#a5503f]/10 px-5 py-4 text-sm text-ink" role="alert"><x-icon name="circle-x" class="mt-0.5 text-[#a5503f]" /> {{ session('payment_error') }}</p>
        @endif
        @if ($order->needsPayment())
            <div class="mt-10 flex flex-col gap-4 bg-bone p-6 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-sm"><span class="font-semibold">Payment pending.</span> Complete the payment to confirm your order.</p>
                <x-button :href="route('checkout.pay', $order)" variant="dark" icon="credit-card">Pay {{ \App\Models\Order::money($order->total) }} now</x-button>
            </div>
        @endif

        <div class="mt-12 grid gap-12 lg:grid-cols-12 lg:gap-16">
            <ul class="divide-y divide-ink/10 border-y border-ink/10 lg:col-span-7" aria-label="Items">
                @foreach ($order->items as $item)
                    <li class="flex items-center gap-5 py-5">
                        <span class="media-frame relative block aspect-[4/5] w-16 shrink-0">
                            @if ($item->image)<img src="{{ asset($item->image) }}" alt="" width="1200" height="1500" class="absolute inset-0 h-full w-full object-cover" loading="lazy">@endif
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold">{{ $item->product_name }}</p>
                            @if ($item->options_label)<p class="text-sm text-ink/70">{{ $item->options_label }}</p>@endif
                            <p class="text-sm text-ink/60">Qty {{ $item->quantity }} × {{ \App\Models\Order::money($item->unit_price) }}</p>
                        </div>
                        <p class="tabular-nums">{{ \App\Models\Order::money($item->line_total) }}</p>
                    </li>
                @endforeach
            </ul>

            <aside class="space-y-px bg-ink/10 lg:col-span-5">
                <div class="bg-bone p-6 sm:p-8">
                    <dl class="space-y-3 text-sm">
                        <div class="flex justify-between gap-6"><dt class="text-ink/60">Order</dt><dd>{{ $order->number }}</dd></div>
                        <div class="flex justify-between gap-6"><dt class="text-ink/60">Status</dt><dd class="mono text-brass">{{ $order->status_label }}</dd></div>
                        <div class="flex justify-between gap-6"><dt class="text-ink/60">Payment</dt><dd class="text-right">{{ $order->payment_label }}<br><span class="text-ink/60">{{ $order->payment_status_label }}</span></dd></div>
                        <div class="flex justify-between gap-6"><dt class="text-ink/60">Subtotal</dt><dd class="tabular-nums">{{ \App\Models\Order::money($order->subtotal) }}</dd></div>
                        <div class="flex justify-between gap-6"><dt class="text-ink/60">Shipping @if ($order->shipping_region && $order->shipping_region !== 'Standard')<span class="text-ink/45">· {{ $order->shipping_region }}</span>@endif</dt><dd class="tabular-nums">{{ $order->shipping ? \App\Models\Order::money($order->shipping) : 'Free' }}</dd></div>
                        <div class="flex justify-between gap-6 border-t border-ink/10 pt-4"><dt class="font-semibold">Total</dt><dd class="display text-2xl tabular-nums">{{ \App\Models\Order::money($order->total) }}</dd></div>
                    </dl>
                </div>
                <div class="bg-bone p-6 sm:p-8">
                    <p class="mono text-smoke">Delivering to</p>
                    <p class="mt-3 font-semibold">{{ $order->customer_name }}</p>
                    <p class="mt-1 text-sm leading-relaxed text-ink/70">{!! collect($order->address_lines)->map(fn ($l) => e($l))->implode('<br>') !!}<br>{{ $order->customer_phone }}</p>
                    @if ($order->notes)
                        <p class="mono mt-6 text-smoke">Notes</p>
                        <p class="mt-2 text-sm whitespace-pre-line text-ink/70">{{ $order->notes }}</p>
                    @endif
                </div>
            </aside>
        </div>

        @if ($order->payments->isNotEmpty())
            <div class="mt-10 border-t border-ink/10 pt-8">
                <p class="mono text-smoke">Payment history</p>
                <ul class="mt-4 space-y-2 text-sm">
                    @foreach ($order->payments as $payment)
                        <li class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1 bg-bone px-4 py-3">
                            <span>
                                <span class="font-semibold tabular-nums">{{ \App\Models\Order::money($payment->amount) }}</span>
                                · {{ $payment->method_label }}@if ($payment->method_detail) ({{ $payment->method_detail }})@endif
                                @if ($payment->status === 'failed' && $payment->error_description)<span class="block text-[#a5503f]">Reason: {{ $payment->error_description }}</span>@endif
                            </span>
                            <span class="text-ink/60">{{ $payment->status_label }} · {{ ($payment->paid_at ?? $payment->created_at)->format('j M, g:i a') }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($order->cancel_requested_at && $order->status !== 'cancelled')
            <p class="mt-10 bg-bone px-5 py-4 text-sm">You asked to cancel this order on {{ $order->cancel_requested_at->format('j M Y') }}. We’ll confirm shortly.</p>
        @elseif ($order->canRequestCancellation())
            <div x-data="{ open: false }" class="mt-10 border-t border-ink/10 pt-8">
                <button type="button" @click="open = !open" class="link-line is-static text-sm text-ink">Need to cancel this order?</button>
                <form x-cloak x-show="open" x-collapse method="POST" action="{{ route('account.orders.cancel', $order) }}" class="mt-6 max-w-xl space-y-5">
                    @csrf
                    <label class="field" for="reason">
                        <textarea id="reason" name="reason" rows="3" placeholder=" " class="field-input peer resize-none"></textarea>
                        <span class="field-label">Reason (optional)</span>
                    </label>
                    <p class="text-xs text-ink/60">Orders can be cancelled before production starts. Prepaid orders are refunded to the original payment method — see our <a href="{{ route('policy', 'cancellation-refund-policy') }}" class="underline">Cancellation &amp; Refund Policy</a>.</p>
                    <x-button type="submit" variant="outline-dark" icon="x">Request cancellation</x-button>
                </form>
            </div>
        @endif

        <div class="mt-12 flex flex-col gap-3 sm:flex-row">
            <x-button :href="route('shop.index')" variant="dark">Continue shopping</x-button>
            <x-button :href="route('contact').'#enquiry'" variant="outline-dark" icon="arrow-right">Questions about this order?</x-button>
        </div>
    </div>
</section>
@endsection
