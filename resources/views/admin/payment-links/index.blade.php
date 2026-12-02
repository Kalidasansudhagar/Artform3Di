@extends('layouts.admin')

@section('title', 'Payment links')

@section('content')
<x-admin.page-header title="Payment links" description="Razorpay payment links for quotes, custom orders and advances. Share by SMS, email or WhatsApp — payments appear in Payments automatically.">
    <x-button :href="route('admin.payment-links.create')" variant="dark" size="sm" icon="plus">Create payment link</x-button>
</x-admin.page-header>

@unless ($enabled)
    <div class="mt-6 flex items-start gap-3 rounded-xl bg-[#c08417]/12 px-4 py-3 text-sm" role="alert">
        <x-icon name="clock" class="mt-0.5 shrink-0 text-[#c08417]" />
        <span>Razorpay is not connected yet, so new links cannot be created. Add <span class="font-mono text-xs">RAZORPAY_KEY_ID</span> and <span class="font-mono text-xs">RAZORPAY_KEY_SECRET</span> to the server’s .env file.</span>
    </div>
@endunless

<nav class="-mx-4 mt-8 flex gap-1 overflow-x-auto px-4 [scrollbar-width:none] sm:mx-0 sm:px-0" aria-label="Filter by status">
    <a href="{{ route('admin.payment-links.index') }}" @class(['shrink-0 rounded-full px-4 py-2 text-xs font-medium transition', 'bg-ink text-paper' => $status === '', 'bg-white ring-1 ring-ink/10 hover:ring-ink/30' => $status !== ''])>All <span class="opacity-60">{{ $counts->sum() }}</span></a>
    @foreach (\App\Models\PaymentLink::STATUSES as $key => [$label])
        <a href="{{ route('admin.payment-links.index', ['status' => $key]) }}" @class(['shrink-0 rounded-full px-4 py-2 text-xs font-medium whitespace-nowrap transition', 'bg-ink text-paper' => $status === $key, 'bg-white ring-1 ring-ink/10 hover:ring-ink/30' => $status !== $key])>{{ $label }} <span class="opacity-60">{{ $counts[$key] ?? 0 }}</span></a>
    @endforeach
</nav>

<section class="mt-6 overflow-hidden rounded-2xl bg-white ring-1 ring-ink/[0.06]">
    @if ($links->isEmpty())
        <div class="px-6 py-20 text-center">
            <x-icon name="send" class="text-3xl text-brass" />
            <p class="mt-4 font-semibold">No payment links yet.</p>
            <p class="mt-1 text-sm text-smoke">Create one for a quote or custom order, or from an enquiry’s page.</p>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full min-w-[900px] text-sm">
                <thead class="border-b border-ink/5 bg-[#faf8f4] text-left text-xs text-smoke">
                    <tr>
                        <th class="px-5 py-3 font-medium lg:px-7">Link</th>
                        <th class="px-3 py-3 font-medium">Customer</th>
                        <th class="px-3 py-3 font-medium">For</th>
                        <th class="px-3 py-3 text-right font-medium">Amount</th>
                        <th class="px-3 py-3 font-medium">Status</th>
                        <th class="px-5 py-3 text-right font-medium lg:px-7">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-ink/5">
                    @foreach ($links as $link)
                        <tr class="align-top transition hover:bg-[#faf8f4]" x-data="{ copied: false }">
                            <td class="px-5 py-3.5 whitespace-nowrap lg:px-7">
                                <p class="font-semibold">{{ $link->number }}</p>
                                <p class="text-xs text-smoke">{{ $link->created_at->format('j M Y') }}@if ($link->expires_at) · expires {{ $link->expires_at->format('j M') }}@endif</p>
                            </td>
                            <td class="px-3 py-3.5 whitespace-nowrap">
                                {{ $link->customer_name }}
                                <p class="text-xs text-smoke">{{ $link->customer_phone ?: $link->customer_email }}</p>
                            </td>
                            <td class="max-w-[16rem] px-3 py-3.5">
                                <span class="line-clamp-2">{{ $link->description }}</span>
                                @if ($link->enquiry)<a href="{{ route('admin.enquiries.show', $link->enquiry) }}" class="text-xs text-smoke hover:underline">Enquiry: {{ $link->enquiry->name }}</a>@endif
                            </td>
                            <td class="px-3 py-3.5 text-right font-semibold whitespace-nowrap tabular-nums">{{ \App\Models\Order::money($link->amount) }}</td>
                            <td class="px-3 py-3.5">
                                <x-admin.status-badge :tone="$link->status_tone" :label="$link->status_label" />
                                @if ($link->paid_at)<p class="mt-1 text-xs text-smoke">{{ $link->paid_at->format('j M Y, g:i a') }}</p>@endif
                            </td>
                            <td class="px-5 py-3.5 lg:px-7">
                                <div class="flex flex-wrap justify-end gap-x-4 gap-y-2 text-xs font-semibold">
                                    @if ($link->short_url && $link->isOpen())
                                        <button type="button" class="inline-flex items-center gap-1.5 hover:underline" @click="navigator.clipboard.writeText(@js($link->short_url)); copied = true; setTimeout(() => copied = false, 2000)">
                                            <x-icon name="check" x-show="copied" x-cloak /><span x-text="copied ? 'Copied' : 'Copy link'">Copy link</span>
                                        </button>
                                        @if ($link->whatsapp_url)
                                            <a href="{{ $link->whatsapp_url }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 hover:underline"><x-icon name="message-circle" /> WhatsApp</a>
                                        @endif
                                    @endif
                                    @if ($link->short_url)
                                        <a href="{{ $link->short_url }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 hover:underline"><x-icon name="external-link" /> Open</a>
                                    @endif
                                    <form method="POST" action="{{ route('admin.payment-links.refresh', $link) }}">@csrf<button type="submit" class="inline-flex items-center gap-1.5 hover:underline"><x-icon name="rotate-ccw" /> Check status</button></form>
                                    @if ($link->isOpen())
                                        <form method="POST" action="{{ route('admin.payment-links.cancel', $link) }}" x-data @submit="if (!confirm('Cancel {{ $link->number }}? The customer will no longer be able to pay with it.')) $event.preventDefault()">
                                            @csrf
                                            <button type="submit" class="inline-flex items-center gap-1.5 text-[#b5432f] hover:underline"><x-icon name="circle-x" /> Cancel</button>
                                        </form>
                                    @endif
                                    @foreach ($link->payments as $payment)
                                        <a href="{{ route('admin.payments.show', $payment) }}" class="inline-flex items-center gap-1.5 hover:underline"><x-icon name="credit-card" /> Payment #{{ $payment->id }}</a>
                                    @endforeach
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>

{{ $links->links('admin.partials.pagination') }}
@endsection
