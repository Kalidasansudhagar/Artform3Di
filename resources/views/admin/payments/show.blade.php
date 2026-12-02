@extends('layouts.admin')

@section('title', 'Payment #'.$payment->id)

@php
    $rows = array_filter([
        'Amount' => \App\Models\Order::money($payment->amount).' '.$payment->currency,
        'Status' => $payment->status_label,
        'Method' => $payment->method_label.($payment->method_detail ? ' · '.$payment->method_detail : ''),
        'Paid on' => $payment->paid_at?->format('j M Y, g:i a'),
        'Razorpay fee' => $payment->fee !== null ? \App\Models\Order::money($payment->fee) : null,
        'Refunded' => $payment->refunded_amount ? \App\Models\Order::money($payment->refunded_amount).($payment->refund_id ? ' · '.$payment->refund_id : '') : null,
        'Failure reason' => $payment->error_description,
        'Razorpay payment ID' => $payment->razorpay_payment_id,
        'Razorpay order ID' => $payment->razorpay_order_id,
        'Recorded' => $payment->created_at->format('j M Y, g:i a'),
    ], fn ($v) => filled($v));
@endphp

@section('content')
<a href="{{ route('admin.payments.index') }}" class="inline-flex items-center gap-2 text-sm text-ink/60 hover:text-ink"><x-icon name="arrow-left" /> All payments</a>

<div class="mt-6 grid gap-4 xl:grid-cols-12">
    <section class="admin-card xl:col-span-8">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <p class="mono text-smoke">{{ $payment->provider === 'cash' ? 'Cash on delivery' : 'Razorpay' }}</p>
                <h2 class="mt-2 text-3xl font-semibold tracking-tight tabular-nums">{{ \App\Models\Order::money($payment->amount) }}</h2>
                <p class="mt-1 text-sm text-smoke">{{ $payment->purpose }}</p>
            </div>
            <x-admin.status-badge :tone="$payment->status_tone" :label="$payment->status_label" />
        </div>

        <dl class="mt-8 divide-y divide-ink/5 border-y border-ink/5">
            @foreach ($rows as $label => $value)
                <div class="grid gap-1 py-3 text-sm sm:grid-cols-[12rem_1fr]">
                    <dt class="text-smoke">{{ $label }}</dt>
                    <dd class="break-all @if (str_contains($label, 'ID')) font-mono text-xs @endif">{{ $value }}</dd>
                </div>
            @endforeach
        </dl>

        @if ($payment->dashboard_url)
            <x-button :href="$payment->dashboard_url" target="_blank" rel="noopener" variant="outline-dark" size="sm" icon="external-link" class="mt-6">Open in Razorpay dashboard</x-button>
        @endif

        @if ($payment->payload)
            <details class="mt-8 rounded-xl bg-[#faf8f4] p-4 text-xs">
                <summary class="cursor-pointer font-medium">Full Razorpay details</summary>
                <pre class="mt-3 overflow-x-auto whitespace-pre-wrap">{{ json_encode($payment->payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre>
            </details>
        @endif
    </section>

    <aside class="space-y-4 xl:col-span-4">
        <section class="admin-card">
            <h3 class="font-semibold">Customer</h3>
            <p class="mt-3 text-sm">{{ $payment->customer_name ?: '—' }}</p>
            @if ($payment->email)<p class="text-sm"><a href="mailto:{{ $payment->email }}" class="hover:underline">{{ $payment->email }}</a></p>@endif
            @if ($payment->contact)<p class="text-sm"><a href="tel:+{{ \App\Support\Contact::phoneDigits($payment->contact) }}" class="hover:underline">{{ $payment->contact }}</a></p>@endif
        </section>

        @if ($payment->order)
            <section class="admin-card">
                <h3 class="font-semibold">Order</h3>
                <a href="{{ route('admin.orders.show', $payment->order) }}" class="mt-3 block text-sm font-semibold hover:underline">{{ $payment->order->number }}</a>
                <p class="text-sm text-smoke">{{ $payment->order->items->sum('quantity') }} item(s) · {{ \App\Models\Order::money($payment->order->total) }} · {{ $payment->order->status_label }}</p>
            </section>
        @endif

        @if ($payment->paymentLink)
            <section class="admin-card">
                <h3 class="font-semibold">Payment link</h3>
                <p class="mt-3 text-sm">{{ $payment->paymentLink->description }}</p>
                <p class="text-sm text-smoke">{{ $payment->paymentLink->number }} · {{ $payment->paymentLink->status_label }}</p>
                @if ($payment->paymentLink->enquiry)
                    <a href="{{ route('admin.enquiries.show', $payment->paymentLink->enquiry) }}" class="mt-2 inline-block text-sm hover:underline">From enquiry: {{ $payment->paymentLink->enquiry->subject }}</a>
                @endif
            </section>
        @endif
    </aside>
</div>
@endsection
