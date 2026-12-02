@extends('layouts.admin')

@section('title', 'Payments')

@section('content')
<x-admin.page-header title="Payments" description="Every payment from the website — received, failed and refunded — with method, customer and Razorpay details.">
    @if (config('artform.features.payment_links'))
        <x-button :href="route('admin.payment-links.create')" variant="dark" size="sm" icon="plus">New payment link</x-button>
    @endif
</x-admin.page-header>

<div class="mt-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    @foreach ([
        ['Received this month', \App\Models\Order::money($stats['month']), 'circle-check', 'text-[#2f8350]'],
        ['Received in total', \App\Models\Order::money($stats['total']), 'credit-card', 'text-brass'],
        ['Refunded', \App\Models\Order::money($stats['refunded']), 'rotate-ccw', 'text-smoke'],
        ['Failed attempts', number_format($stats['failed']), 'circle-x', 'text-[#b5432f]'],
    ] as [$label, $value, $icon, $color])
        <div class="admin-card">
            <div class="flex items-center justify-between">
                <p class="text-sm text-ink/60">{{ $label }}</p>
                <x-icon :name="$icon" class="{{ $color }}" />
            </div>
            <p class="mt-4 text-3xl font-semibold tracking-tight tabular-nums">{{ $value }}</p>
        </div>
    @endforeach
</div>

<div class="mt-8 flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
    <nav class="-mx-4 flex gap-1 overflow-x-auto px-4 [scrollbar-width:none] sm:mx-0 sm:px-0" aria-label="Filter by status">
        @php $total = $counts->sum(); @endphp
        <a href="{{ route('admin.payments.index', array_filter(['q' => $search, 'method' => $method])) }}" @class(['shrink-0 rounded-full px-4 py-2 text-xs font-medium transition', 'bg-ink text-paper' => $status === '', 'bg-white ring-1 ring-ink/10 hover:ring-ink/30' => $status !== ''])>All <span class="opacity-60">{{ $total }}</span></a>
        @foreach (\App\Models\Payment::STATUSES as $key => [$label])
            <a href="{{ route('admin.payments.index', array_filter(['status' => $key, 'q' => $search, 'method' => $method])) }}" @class(['shrink-0 rounded-full px-4 py-2 text-xs font-medium whitespace-nowrap transition', 'bg-ink text-paper' => $status === $key, 'bg-white ring-1 ring-ink/10 hover:ring-ink/30' => $status !== $key])>{{ $label }} <span class="opacity-60">{{ $counts[$key] ?? 0 }}</span></a>
        @endforeach
    </nav>
    <form method="GET" class="flex w-full gap-2 lg:w-auto">
        @if ($status)<input type="hidden" name="status" value="{{ $status }}">@endif
        <label for="method" class="sr-only">Payment method</label>
        <select id="method" name="method" class="admin-input w-40" onchange="this.form.submit()">
            <option value="">All methods</option>
            @foreach ($methods as $m)
                <option value="{{ $m }}" @selected($method === $m)>{{ \App\Models\Payment::METHODS[$m] ?? ucfirst($m) }}</option>
            @endforeach
        </select>
        <div class="relative flex-1 lg:w-72">
            <label for="q" class="sr-only">Search payments</label>
            <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3.5 -translate-y-1/2 text-smoke" />
            <input id="q" name="q" type="search" value="{{ $search }}" placeholder="Payment ID, name, email, phone, order…" class="admin-input pl-10">
        </div>
    </form>
</div>

<section class="mt-6 overflow-hidden rounded-2xl bg-white ring-1 ring-ink/[0.06]">
    @if ($payments->isEmpty())
        <div class="px-6 py-20 text-center">
            <x-icon name="credit-card" class="text-3xl text-brass" />
            <p class="mt-4 font-semibold">{{ $search || $status || $method ? 'No payments match these filters.' : 'No payments yet.' }}</p>
            <p class="mt-1 text-sm text-smoke">Online payments and cash collected on delivery appear here.</p>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full min-w-[860px] text-sm">
                <thead class="border-b border-ink/5 bg-[#faf8f4] text-left text-xs text-smoke">
                    <tr>
                        <th class="px-5 py-3 font-medium lg:px-7">Payment</th>
                        <th class="px-3 py-3 font-medium">Customer</th>
                        <th class="px-3 py-3 font-medium">For</th>
                        <th class="px-3 py-3 font-medium">Method</th>
                        <th class="px-3 py-3 text-right font-medium">Amount</th>
                        <th class="px-3 py-3 font-medium">Status</th>
                        <th class="px-5 py-3 text-right font-medium lg:px-7">Date</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-ink/5">
                    @foreach ($payments as $payment)
                        <tr class="transition hover:bg-[#faf8f4]">
                            <td class="px-5 py-3.5 whitespace-nowrap lg:px-7">
                                <a href="{{ route('admin.payments.show', $payment) }}" class="font-semibold hover:underline">#{{ $payment->id }}</a>
                                <p class="font-mono text-[11px] text-smoke">{{ $payment->razorpay_payment_id ?? ($payment->provider === 'cash' ? 'Cash' : '—') }}</p>
                            </td>
                            <td class="px-3 py-3.5">
                                {{ $payment->customer_name ?: '—' }}
                                <p class="text-xs text-smoke">{{ $payment->contact ?: $payment->email }}</p>
                            </td>
                            <td class="max-w-[14rem] px-3 py-3.5">
                                @if ($payment->order)
                                    <a href="{{ route('admin.orders.show', $payment->order) }}" class="hover:underline">Order {{ $payment->order->number }}</a>
                                @elseif ($payment->paymentLink)
                                    <span class="line-clamp-1">{{ $payment->paymentLink->description }}</span>
                                    <p class="text-xs text-smoke">{{ $payment->paymentLink->number }}</p>
                                @else
                                    <span class="line-clamp-1 text-ink/70">{{ $payment->description ?: '—' }}</span>
                                @endif
                            </td>
                            <td class="px-3 py-3.5 whitespace-nowrap">
                                {{ $payment->method_label }}
                                @if ($payment->method_detail)<p class="text-xs text-smoke">{{ $payment->method_detail }}</p>@endif
                            </td>
                            <td class="px-3 py-3.5 text-right font-semibold whitespace-nowrap tabular-nums">{{ \App\Models\Order::money($payment->amount) }}</td>
                            <td class="max-w-[12rem] px-3 py-3.5">
                                <x-admin.status-badge :tone="$payment->status_tone" :label="$payment->status_label" />
                                @if ($payment->status === 'failed' && $payment->error_description)<p class="mt-1 line-clamp-2 text-xs text-[#b5432f]">{{ $payment->error_description }}</p>@endif
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap text-smoke lg:px-7" title="{{ ($payment->paid_at ?? $payment->created_at)->format('j M Y, g:i a') }}">{{ ($payment->paid_at ?? $payment->created_at)->format('j M Y') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>

{{ $payments->links('admin.partials.pagination') }}
@endsection
