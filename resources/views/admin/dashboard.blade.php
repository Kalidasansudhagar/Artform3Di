@extends('layouts.admin')

@section('title', 'Dashboard')

{{-- Live figures from App\Support\AdminStats. --}}

@php
    $money = fn ($v) => '₹'.number_format((int) $v);
    $firstName = strtok(auth()->user()->name, ' ');
@endphp

@section('content')
<div x-data="{ range: @js($defaultRange) }" x-init="$watch('range', r => window.dispatchEvent(new CustomEvent('admin-range', { detail: r })))" class="space-y-3">

    {{-- Welcome --}}
    <section class="flex flex-col gap-3 rounded-2xl bg-white px-5 py-4 ring-1 ring-ink/[0.06] sm:flex-row sm:items-center sm:justify-between lg:px-6">
        <div>
            <h2 class="display text-2xl lg:text-3xl">Welcome back, <span class="whitespace-nowrap"><em>{{ $firstName }}!</em> <span aria-hidden="true">👋</span></span></h2>
            <p class="mt-0.5 text-[13px] text-ink/60">Here’s what’s happening across orders, enquiries and the shop today.</p>
        </div>
        <div class="flex items-center gap-6">
            <p class="hidden text-right text-xs text-smoke italic lg:block">“Bringing your ideas<br>to life in 3D.”</p>
            <p class="inline-flex items-center gap-2 rounded-full bg-[#faf8f4] px-3.5 py-1.5 text-[13px] font-medium ring-1 ring-ink/[0.06]">
                <x-icon name="calendar-days" class="text-brass" /> {{ now()->format('D, j M Y') }}
            </p>
        </div>
    </section>

    {{-- KPI cards --}}
    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($kpis as $kpi)
            @php $peak = max(1, ...$kpi['bars']); @endphp
            <a href="{{ $kpi['url'] }}" class="group relative flex items-start gap-3 overflow-hidden rounded-2xl bg-white p-4 ring-1 ring-ink/[0.06] transition hover:-translate-y-0.5 hover:shadow-[0_10px_30px_-12px_rgba(20,18,15,0.18)]">
                <span class="flex size-10 shrink-0 items-center justify-center rounded-full text-lg bg-brass/15 text-[#8a6d3b]">
                    <x-icon :name="$kpi['icon']" />
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block text-[13px] font-medium text-ink/65">{{ $kpi['label'] }}</span>
                    <span class="mt-1 block text-2xl font-semibold tracking-tight tabular-nums">{{ $kpi['format'] === 'currency' ? $money($kpi['value']) : number_format($kpi['value']) }}</span>
                    <span class="mt-1 flex items-center gap-1.5 text-[11px] text-smoke">
                        @if ($kpi['delta'] === null)
                            <span class="inline-flex items-center gap-1 font-semibold text-[#2f8350]"><x-icon name="trending-up" /> New</span>
                        @elseif ($kpi['delta'] > 0)
                            <span class="inline-flex items-center gap-1 font-semibold text-[#2f8350]"><x-icon name="trending-up" /> {{ $kpi['delta'] }}%</span>
                        @elseif ($kpi['delta'] < 0)
                            <span class="inline-flex items-center gap-1 font-semibold text-[#b5432f]"><x-icon name="trending-down" /> {{ abs($kpi['delta']) }}%</span>
                        @else
                            <span class="font-semibold text-ink/50">0%</span>
                        @endif
                        vs last month
                    </span>
                </span>
                {{-- Last 12 days --}}
                <span class="absolute right-4 bottom-4 flex h-6 items-end gap-[3px]" aria-hidden="true" title="Last 12 days">
                    @foreach ($kpi['bars'] as $bar)
                        <span class="w-[3px] rounded-full bg-brass" style="height: {{ max(10, $bar / $peak * 100) }}%; opacity: {{ $bar ? 0.9 : 0.25 }}"></span>
                    @endforeach
                </span>
            </a>
        @endforeach
    </div>

    {{-- Status cards --}}
    <div class="grid grid-cols-2 gap-3 md:grid-cols-3 2xl:grid-cols-6">
        @foreach ($statusCards as $card)
            <a href="{{ $card['url'] }}" class="group flex items-center gap-2.5 rounded-xl bg-white px-3 py-2.5 ring-1 ring-ink/[0.06] transition hover:ring-brass/50">
                <span class="flex size-8 shrink-0 items-center justify-center rounded-full text-[15px] bg-brass/15 text-[#8a6d3b]">
                    <x-icon :name="$card['icon']" />
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block truncate text-xs text-ink/60">{{ $card['label'] }}</span>
                    <span class="block text-base leading-tight font-semibold tabular-nums">{{ number_format($card['value']) }}</span>
                </span>
                <x-icon name="chevron-right" class="shrink-0 text-sm text-ink/25 transition group-hover:translate-x-0.5 group-hover:text-ink/60" />
            </a>
        @endforeach
    </div>

    {{-- Sales chart + donuts --}}
    <div class="grid gap-3 md:grid-cols-2 2xl:grid-cols-12">
        <section class="flex flex-col rounded-2xl bg-white p-5 ring-1 ring-ink/[0.06] md:col-span-2 2xl:col-span-6" aria-labelledby="sales-title">
            <div class="flex items-center justify-between gap-4">
                <div>
                    <h3 id="sales-title" class="text-[15px] font-semibold">Sales overview</h3>
                    <p class="mt-0.5 text-xs text-smoke">Paid orders · <span class="font-semibold text-ink tabular-nums" x-text="'₹' + new Intl.NumberFormat('en-IN').format(@js($sales)[range].reduce((s, p) => s + p.value, 0))"></span></p>
                </div>
                <label class="sr-only" for="sales-range">Date range</label>
                <select id="sales-range" x-model="range" class="rounded-lg bg-white py-1.5 pr-8 pl-3 text-[13px] ring-1 ring-ink/15 outline-none focus:ring-2 focus:ring-ink/30">
                    @foreach ($ranges as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="relative mt-4 h-56 2xl:h-auto 2xl:min-h-56 2xl:flex-1" data-admin-chart data-format="currency" data-label="sales" data-range="{{ $defaultRange }}" data-series='@json($sales)'>
                <noscript><p class="text-sm text-smoke">Enable JavaScript to view the chart.</p></noscript>
            </div>
        </section>

        @foreach ([['By category', $categories, 'Products', route('admin.products.index')], ['Order status', $orderStatuses, 'Orders', route('admin.orders.index')]] as [$title, $donut, $unit, $url])
            <section class="flex flex-col rounded-2xl bg-white p-5 ring-1 ring-ink/[0.06] 2xl:col-span-3">
                <div class="flex items-center justify-between gap-3">
                    <h3 class="truncate text-[15px] font-semibold">{{ $title }}</h3>
                    <a href="{{ $url }}" class="shrink-0 text-xs font-semibold whitespace-nowrap text-[#8a6d3b] hover:underline">View all →</a>
                </div>
                @if ($donut['total'])
                    <div class="relative mx-auto mt-4 size-32">
                        <svg viewBox="0 0 42 42" class="size-full" role="img" aria-label="{{ $title }}: {{ collect($donut['slices'])->map(fn ($s) => $s['label'].' '.$s['percent'].'%')->join(', ') }}">
                            <circle cx="21" cy="21" r="15.915" fill="none" stroke="#f1ede6" stroke-width="5" />
                            @foreach ($donut['slices'] as $slice)
                                <circle cx="21" cy="21" r="15.915" fill="none" stroke="{{ $slice['color'] }}" stroke-width="5"
                                        stroke-dasharray="{{ max(0, $slice['dash'] - (count($donut['slices']) > 1 ? 0.6 : 0)) }} {{ 100 - max(0, $slice['dash'] - (count($donut['slices']) > 1 ? 0.6 : 0)) }}" stroke-dashoffset="{{ $slice['offset'] }}" />
                            @endforeach
                        </svg>
                        <span class="absolute inset-0 flex flex-col items-center justify-center">
                            <span class="text-xl font-semibold tabular-nums">{{ number_format($donut['total']) }}</span>
                            <span class="text-[11px] text-smoke">{{ $unit }}</span>
                        </span>
                    </div>
                    <ul class="mt-4 space-y-1.5 text-[13px]">
                        @foreach (array_slice($donut['slices'], 0, 6) as $slice)
                            <li class="flex items-center gap-2.5">
                                <span class="size-2 shrink-0 rounded-full" style="background: {{ $slice['color'] }}"></span>
                                <span class="min-w-0 flex-1 truncate">{{ $slice['label'] }}</span>
                                <span class="text-smoke tabular-nums">{{ $slice['percent'] }}%</span>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="my-auto py-12 text-center text-sm text-smoke">Nothing to show yet.</p>
                @endif
            </section>
        @endforeach
    </div>

    {{-- Recent orders + top selling --}}
    <div class="grid gap-3 xl:grid-cols-2">
        <section class="overflow-hidden rounded-2xl bg-white ring-1 ring-ink/[0.06]" aria-labelledby="orders-title">
            <div class="flex items-center justify-between px-5 py-4">
                <h3 id="orders-title" class="text-[15px] font-semibold">Recent orders</h3>
                <a href="{{ route('admin.orders.index') }}" class="text-xs font-semibold text-[#8a6d3b] hover:underline">View all →</a>
            </div>
            @if ($recentOrders->isEmpty())
                <p class="border-t border-ink/5 px-6 py-12 text-center text-sm text-smoke">No orders yet.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[560px] text-[13px]">
                        <thead class="border-y border-ink/5 bg-[#faf8f4] text-left text-xs text-smoke">
                            <tr>
                                <th class="px-5 py-2.5 font-medium lg:px-6">Order</th>
                                <th class="px-3 py-2.5 font-medium">Customer</th>
                                <th class="px-3 py-2.5 font-medium">Product</th>
                                <th class="px-3 py-2.5 text-right font-medium">Amount</th>
                                <th class="px-5 py-2.5 font-medium lg:px-6">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-ink/5">
                            @foreach ($recentOrders as $order)
                                @php $first = $order->items->first(); @endphp
                                <tr class="transition hover:bg-[#faf8f4]">
                                    <td class="px-5 py-2.5 lg:px-6"><a href="{{ route('admin.orders.show', $order) }}" class="font-semibold whitespace-nowrap text-[#8a6d3b] hover:underline">{{ $order->number }}</a></td>
                                    <td class="px-3 py-2.5">{{ $order->customer_name }}</td>
                                    <td class="max-w-[14rem] px-3 py-2.5 text-ink/65"><span class="line-clamp-2">{{ $first?->product_name ?? '—' }}@if ($order->items->count() > 1) +{{ $order->items->count() - 1 }}@endif</span></td>
                                    <td class="px-3 py-2.5 text-right font-medium whitespace-nowrap tabular-nums">{{ $money($order->total) }}</td>
                                    <td class="px-5 py-2.5 lg:px-6"><x-admin.status-badge :tone="$order->status_tone" :label="$order->status_label" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section class="overflow-hidden rounded-2xl bg-white ring-1 ring-ink/[0.06]" aria-labelledby="top-title">
            <div class="flex items-center justify-between px-5 py-4">
                <h3 id="top-title" class="text-[15px] font-semibold">Top selling products</h3>
                <a href="{{ route('admin.products.index') }}" class="text-xs font-semibold text-[#8a6d3b] hover:underline">View all →</a>
            </div>
            @if ($topProducts->isEmpty())
                <p class="border-t border-ink/5 px-6 py-12 text-center text-sm text-smoke">Best sellers appear once orders come in.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[480px] text-[13px]">
                        <thead class="border-y border-ink/5 bg-[#faf8f4] text-left text-xs text-smoke">
                            <tr>
                                <th class="w-12 px-5 py-2.5 font-medium lg:px-6">#</th>
                                <th class="px-3 py-2.5 font-medium">Product</th>
                                <th class="px-3 py-2.5 text-right font-medium">Sold</th>
                                <th class="px-5 py-2.5 text-right font-medium lg:px-6">Revenue</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-ink/5">
                            @foreach ($topProducts as $i => $top)
                                <tr class="transition hover:bg-[#faf8f4]">
                                    <td class="px-5 py-2.5 text-smoke lg:px-6">{{ $i + 1 }}</td>
                                    <td class="px-3 py-2.5">
                                        <span class="flex items-center gap-3">
                                            <img src="{{ asset($top->image ?: 'assets/images/collections/bespoke.svg') }}" alt="" class="size-8 shrink-0 rounded-md object-cover ring-1 ring-ink/5" loading="lazy">
                                            <span class="font-medium">{{ $top->product_name }}</span>
                                        </span>
                                    </td>
                                    <td class="px-3 py-2.5 text-right tabular-nums">{{ (int) $top->sold }}</td>
                                    <td class="px-5 py-2.5 text-right font-medium tabular-nums lg:px-6">{{ $money($top->revenue) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>

    {{-- Enquiries, customers, activity --}}
    <div class="grid gap-3 xl:grid-cols-3">
        <section class="overflow-hidden rounded-2xl bg-white ring-1 ring-ink/[0.06]" aria-labelledby="enq-title">
            <div class="flex items-center justify-between px-5 py-4">
                <h3 id="enq-title" class="text-[15px] font-semibold">Recent enquiries</h3>
                <a href="{{ route('admin.enquiries.index') }}" class="text-xs font-semibold text-[#8a6d3b] hover:underline">View all →</a>
            </div>
            @if ($recentEnquiries->isEmpty())
                <p class="border-t border-ink/5 px-6 py-12 text-center text-sm text-smoke">No enquiries yet.</p>
            @else
                <table class="w-full text-[13px]">
                    <thead class="border-y border-ink/5 bg-[#faf8f4] text-left text-xs text-smoke">
                        <tr><th class="px-5 py-2.5 font-medium lg:px-6">From</th><th class="px-3 py-2.5 font-medium">Status</th><th class="px-5 py-2.5 text-right font-medium lg:px-6">Action</th></tr>
                    </thead>
                    <tbody class="divide-y divide-ink/5">
                        @foreach ($recentEnquiries as $enquiry)
                            <tr class="transition hover:bg-[#faf8f4]">
                                <td class="max-w-0 px-5 py-2.5 lg:px-6">
                                    <p class="truncate font-medium">{{ $enquiry->name }}</p>
                                    <p class="truncate text-xs text-smoke">{{ $enquiry->subject }} · {{ $enquiry->created_at->diffForHumans(short: true) }}</p>
                                </td>
                                <td class="px-3 py-3"><x-admin.status-badge :tone="$enquiry->status_tone" :label="$enquiry->status_label" /></td>
                                <td class="px-5 py-2.5 text-right lg:px-6"><a href="{{ route('admin.enquiries.show', $enquiry) }}#reply" class="rounded-lg px-3 py-1.5 text-xs font-semibold ring-1 ring-ink/15 transition hover:bg-ink hover:text-paper">Reply</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </section>

        <section class="overflow-hidden rounded-2xl bg-white ring-1 ring-ink/[0.06]" aria-labelledby="cust-title">
            <div class="flex items-center justify-between px-5 py-4">
                <h3 id="cust-title" class="text-[15px] font-semibold">New customers</h3>
                <a href="{{ route('admin.customers.index') }}" class="text-xs font-semibold text-[#8a6d3b] hover:underline">View all →</a>
            </div>
            @if ($newCustomers->isEmpty())
                <p class="border-t border-ink/5 px-6 py-12 text-center text-sm text-smoke">No customer accounts yet.</p>
            @else
                <table class="w-full text-[13px]">
                    <thead class="border-y border-ink/5 bg-[#faf8f4] text-left text-xs text-smoke">
                        <tr><th class="px-5 py-2.5 font-medium lg:px-6">Customer</th><th class="px-3 py-2.5 text-right font-medium">Orders</th><th class="px-5 py-2.5 text-right font-medium lg:px-6">Spent</th></tr>
                    </thead>
                    <tbody class="divide-y divide-ink/5">
                        @foreach ($newCustomers as $customer)
                            <tr class="transition hover:bg-[#faf8f4]">
                                <td class="px-5 py-2.5 lg:px-6">
                                    <span class="flex items-center gap-3">
                                        <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-brass/20 text-[10px] font-semibold text-ink">{{ $customer->initials }}</span>
                                        <span class="min-w-0">
                                            <a href="{{ route('admin.customers.index', ['q' => $customer->email]) }}" class="block leading-snug font-medium break-words hover:underline">{{ $customer->name }}</a>
                                            <span class="block text-xs whitespace-nowrap text-smoke">Joined {{ $customer->created_at->diffForHumans(short: true) }}</span>
                                        </span>
                                    </span>
                                </td>
                                <td class="px-3 py-2.5 text-right tabular-nums">{{ $customer->orders_count }}</td>
                                <td class="px-5 py-2.5 text-right font-medium tabular-nums lg:px-6">{{ $money($customer->spent) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </section>

        <section class="overflow-hidden rounded-2xl bg-white ring-1 ring-ink/[0.06]" aria-labelledby="act-title">
            <div class="flex items-center justify-between px-5 py-4">
                <h3 id="act-title" class="text-[15px] font-semibold">Recent activity</h3>
            </div>
            @if (! $activity)
                <p class="border-t border-ink/5 px-6 py-12 text-center text-sm text-smoke">Activity appears here as things happen.</p>
            @else
                <ul class="divide-y divide-ink/5 border-t border-ink/5">
                    @foreach ($activity as $item)
                        <li>
                            <a href="{{ $item['url'] }}" class="flex items-center gap-3 px-5 py-2.5 transition hover:bg-[#faf8f4] lg:px-6">
                                <span class="flex size-8 shrink-0 items-center justify-center rounded-full text-sm bg-brass/15 text-[#8a6d3b]"><x-icon :name="$item['icon']" /></span>
                                <span class="min-w-0">
                                    <span class="block truncate text-[13px]">{{ $item['text'] }}</span>
                                    <span class="block text-xs text-smoke">{{ $item['at']->diffForHumans() }}</span>
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</div>
@endsection
