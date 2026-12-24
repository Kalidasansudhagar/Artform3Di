@extends('layouts.app')

@section('title', 'Payment — Order '.$order->number)
@section('header_theme', 'light')
@section('robots', 'noindex')

@section('content')
<section class="bg-paper pt-[calc(var(--header-h)+4rem)] pb-24 lg:pb-32">
    <div class="container-x max-w-3xl">
        <p class="eyebrow text-smoke">Secure payment</p>
        <h1 class="display mt-6 text-display-2">Pay for order <em>{{ $order->number }}</em></h1>

        <div class="mt-12 bg-bone p-6 sm:p-8">
            <ul class="divide-y divide-ink/10">
                @foreach ($order->items as $item)
                    <li class="flex items-center justify-between gap-6 py-3 text-sm">
                        <span>{{ $item->product_name }}@if ($item->options_label) <span class="text-ink/55">({{ $item->options_label }})</span>@endif × {{ $item->quantity }}</span>
                        <span class="tabular-nums">{{ \App\Models\Order::money($item->line_total) }}</span>
                    </li>
                @endforeach
                <li class="flex justify-between gap-6 py-3 text-sm"><span class="text-ink/60">Shipping</span><span>{{ $order->shipping ? \App\Models\Order::money($order->shipping) : 'Free' }}</span></li>
            </ul>
            <div class="mt-4 flex items-baseline justify-between gap-6 border-t border-ink/10 pt-5">
                <p class="font-semibold">Total</p>
                <p class="display text-3xl tabular-nums">{{ \App\Models\Order::money($order->total) }}</p>
            </div>

            <div x-data="razorpayCheckout(@js([
                'key' => $keyId,
                'amount' => $order->total * 100,
                'order_id' => $order->razorpay_order_id,
                'name' => 'Artform 3Di',
                'description' => 'Order '.$order->number,
                'image' => asset('assets/images/brand/logo-dark.png'),
                'prefill' => ['name' => $order->customer_name, 'email' => $order->customer_email, 'contact' => $order->customer_phone],
                'theme' => ['color' => '#0c0c0d'],
            ]))" class="mt-8">
                <button type="button" class="btn btn-dark btn-lg w-full" @click="open()" :disabled="busy">
                    <span x-text="busy ? 'Opening secure payment…' : 'Pay {{ \App\Models\Order::money($order->total) }}'">Pay {{ \App\Models\Order::money($order->total) }}</span>
                    <span class="btn-icon"><x-icon name="credit-card" /></span>
                </button>
                <p class="mt-4 flex items-center justify-center gap-2 text-xs text-ink/55"><x-icon name="shield-check" /> Payments are processed securely by Razorpay.</p>

                <form x-ref="success" method="POST" action="{{ route('checkout.verify', $order) }}" class="hidden">
                    @csrf
                    <input type="hidden" name="razorpay_payment_id" x-ref="paymentId">
                    <input type="hidden" name="razorpay_order_id" x-ref="orderId">
                    <input type="hidden" name="razorpay_signature" x-ref="signature">
                </form>
                <form x-ref="failure" method="POST" action="{{ route('checkout.failed', $order) }}" class="hidden">
                    @csrf
                    <input type="hidden" name="reason" x-ref="reason">
                    <input type="hidden" name="payment_id" x-ref="failedPaymentId">
                </form>
            </div>
        </div>

        <a href="{{ route('account.orders.show', $order) }}" class="link-line is-static mt-8 inline-block text-sm text-ink">Pay later from My Account</a>
    </div>
</section>
@endsection

@push('scripts')
    <script src="https://checkout.razorpay.com/v1/checkout.js" defer></script>
@endpush
