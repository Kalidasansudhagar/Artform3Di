@extends('layouts.admin')

@section('title', 'Order '.$order->number)

@php
    $phoneDigits = \App\Support\Contact::phoneDigits($order->customer_phone);
    $whatsapp = \App\Support\Contact::whatsappUrl($order->customer_phone);
@endphp

@section('content')
<a href="{{ route('admin.orders.index') }}" class="inline-flex items-center gap-2 text-sm text-ink/60 hover:text-ink"><x-icon name="arrow-left" /> All orders</a>

@if ($order->cancel_requested_at && $order->status !== 'cancelled')
    <div class="mt-6 flex items-start gap-3 rounded-xl bg-[#c08417]/12 px-4 py-3 text-sm" role="alert">
        <x-icon name="clock" class="mt-0.5 shrink-0 text-[#c08417]" />
        <span><span class="font-semibold">Cancellation requested</span> on {{ $order->cancel_requested_at->format('j M Y, g:i a') }}.@if ($order->cancellation_reason) Reason: “{{ $order->cancellation_reason }}”.@endif Set the status to Cancelled (and refund if paid) using the panel on the right.</span>
    </div>
@endif

<div class="mt-6 grid gap-4 xl:grid-cols-12">
    <div class="space-y-4 xl:col-span-8">
        <section class="admin-card">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <p class="mono text-smoke">{{ $order->payment_label }}</p>
                    <h2 class="mt-2 text-2xl font-semibold tracking-tight">Order {{ $order->number }}</h2>
                    <p class="mt-1 text-sm text-smoke">Placed {{ $order->created_at->format('j M Y, g:i a') }} · {{ $order->created_at->diffForHumans() }}</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <x-admin.status-badge :tone="$order->status_tone" :label="$order->status_label" />
                    <x-admin.status-badge :tone="$order->payment_status_tone" :label="$order->payment_status_label" />
                </div>
            </div>

            <div class="mt-8 overflow-x-auto">
                <table class="w-full min-w-[520px] text-sm">
                    <thead class="border-b border-ink/5 text-left text-xs text-smoke">
                        <tr>
                            <th class="py-3 font-medium">Product</th>
                            <th class="px-3 py-3 text-right font-medium">Price</th>
                            <th class="px-3 py-3 text-right font-medium">Qty</th>
                            <th class="py-3 text-right font-medium">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-ink/5">
                        @foreach ($order->items as $item)
                            <tr>
                                <td class="py-3">
                                    <div class="flex items-center gap-3">
                                        @if ($item->image)<img src="{{ asset($item->image) }}" alt="" class="h-12 w-10 rounded-md object-cover" width="40" height="48">@endif
                                        <div>
                                            <p class="font-semibold">{{ $item->product_name }}</p>
                                            @if ($item->options_label)<p class="text-xs text-ink/70">{{ $item->options_label }}</p>@endif
                                            @if ($item->product_id)
                                                <a href="{{ route('admin.products.edit', $item->product_id) }}" class="text-xs text-smoke hover:underline">Edit product</a>
                                            @else
                                                <p class="text-xs text-smoke">Product since deleted</p>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="px-3 py-3 text-right tabular-nums">{{ \App\Models\Order::money($item->unit_price) }}</td>
                                <td class="px-3 py-3 text-right tabular-nums">{{ $item->quantity }}</td>
                                <td class="py-3 text-right font-semibold tabular-nums">{{ \App\Models\Order::money($item->line_total) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="border-t border-ink/10">
                        <tr><td colspan="3" class="pt-3 text-right text-smoke">Subtotal</td><td class="pt-3 text-right tabular-nums">{{ \App\Models\Order::money($order->subtotal) }}</td></tr>
                        <tr><td colspan="3" class="text-right text-smoke">Shipping @if ($order->shipping_region)<span class="text-ink/50">· {{ $order->shipping_region }}</span>@endif</td><td class="text-right tabular-nums">{{ $order->shipping ? \App\Models\Order::money($order->shipping) : 'Free' }}</td></tr>
                        @if ($order->shipping_match_reason)
                            <tr><td colspan="4" class="text-right text-xs text-smoke">Priced by {{ $order->shipping_rule_name ?? 'the default fee' }}@if ($order->shipping_rule_name && ! $order->shipping_rule_id) (rule since deleted)@endif — {{ $order->shipping_match_reason }}</td></tr>
                        @endif
                        <tr><td colspan="3" class="py-3 text-right text-smoke">Total</td><td class="py-3 text-right text-lg font-semibold tabular-nums">{{ \App\Models\Order::money($order->total) }}</td></tr>
                    </tfoot>
                </table>
            </div>

            @if ($order->notes)
                <p class="mt-6 text-xs text-smoke">Customer notes</p>
                <div class="mt-2 rounded-xl bg-[#faf8f4] p-4 text-sm leading-relaxed whitespace-pre-line">{{ $order->notes }}</div>
            @endif
        </section>

        <section class="admin-card">
            <h3 class="font-semibold">Customer &amp; delivery</h3>
            <dl class="mt-5 grid gap-6 sm:grid-cols-3">
                <div>
                    <dt class="text-xs text-smoke">Name</dt>
                    <dd class="mt-1 text-sm">{{ $order->customer_name }}</dd>
                    @if ($order->user)<dd class="text-xs text-smoke">Account: {{ $order->user->name }}</dd>@endif
                </div>
                <div>
                    <dt class="text-xs text-smoke">Contact</dt>
                    <dd class="mt-1 text-sm break-all"><a href="mailto:{{ $order->customer_email }}" class="hover:underline">{{ $order->customer_email }}</a></dd>
                    <dd class="text-sm"><a href="tel:+{{ $phoneDigits }}" class="hover:underline">{{ $order->customer_phone }}</a></dd>
                </div>
                <div>
                    <dt class="text-xs text-smoke">Delivery address</dt>
                    <dd class="mt-1 text-sm leading-relaxed">{!! collect($order->address_lines)->map(fn ($l) => e($l))->implode('<br>') !!}</dd>
                </div>
            </dl>
            <div class="mt-6 flex flex-wrap gap-2 border-t border-ink/5 pt-6">
                <x-button href="mailto:{{ $order->customer_email }}?subject={{ rawurlencode('Your Artform 3Di order '.$order->number) }}" variant="dark" size="sm" icon="mail">Email customer</x-button>
                @if ($whatsapp)
                    <x-button :href="$whatsapp" target="_blank" rel="noopener" variant="outline-dark" size="sm" icon="send">WhatsApp</x-button>
                    <x-button href="tel:+{{ $phoneDigits }}" variant="outline-dark" size="sm" icon="phone">Call</x-button>
                @endif
            </div>
        </section>
    </div>

    <aside class="xl:col-span-4">
        <form method="POST" action="{{ route('admin.orders.update', $order) }}" class="admin-card space-y-5">
            @csrf
            @method('PUT')
            <h3 class="font-semibold">Manage</h3>
            <div>
                <label for="status" class="text-sm font-medium">Status</label>
                <select id="status" name="status" class="admin-input mt-2">
                    @foreach (\App\Models\Order::STATUSES as $key => [$label])
                        <option value="{{ $key }}" @selected(old('status', $order->status) === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                <p class="mt-1.5 text-xs text-smoke">The customer sees this status in My Account.</p>
                <label class="mt-3 flex cursor-pointer items-center gap-2 text-sm">
                    <input type="checkbox" name="notify" value="1" class="accent-ink" checked> Email the customer if the status changes
                </label>
            </div>
            <div>
                <label for="payment_status" class="text-sm font-medium">Payment</label>
                <select id="payment_status" name="payment_status" class="admin-input mt-2">
                    @foreach (\App\Models\Order::PAYMENT_STATUSES as $key => [$label])
                        <option value="{{ $key }}" @selected(old('payment_status', $order->payment_status) === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                <p class="mt-1.5 text-xs text-smoke">
                    @if ($order->razorpay_payment_id)Razorpay payment {{ $order->razorpay_payment_id }}@if ($order->paid_at) · paid {{ $order->paid_at->format('j M Y, g:i a') }}@endif.
                    @elseif ($order->payment_method === 'cod')Mark as Paid when cash is collected on delivery.
                    @else Online payments update automatically.@endif
                    @if ($order->refund_id) Refund {{ $order->refund_id }}.@endif
                </p>
            </div>
            <x-admin.input name="admin_notes" label="Internal notes" type="textarea" rows="6" :value="old('admin_notes', $order->admin_notes)" hint="Only visible to admins." />
            <button type="submit" class="btn btn-dark w-full"><span>Save changes</span><span class="btn-icon"><x-icon name="check" /></span></button>
        </form>

        @if ($order->payment_status === 'paid')
            <form method="POST" action="{{ route('admin.orders.refund', $order) }}" class="admin-card mt-4" x-data
                  @submit="if (!confirm('Cancel order {{ $order->number }} and refund {{ \App\Models\Order::money($order->total) }}? This cannot be undone.')) $event.preventDefault()">
                @csrf
                <h3 class="font-semibold">Cancel &amp; refund</h3>
                <p class="mt-1 text-sm text-smoke">
                    @if ($order->payment_method === 'razorpay')
                        Refunds {{ \App\Models\Order::money($order->total) }} to the customer through Razorpay and cancels the order.
                    @else
                        Marks the order as cancelled and refunded — refund the customer yourself first.
                    @endif
                </p>
                <button type="submit" class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-[#b5432f] hover:underline"><x-icon name="rotate-ccw" /> Cancel &amp; refund</button>
            </form>
        @endif

        <section class="admin-card mt-4">
            <h3 class="font-semibold">Payments</h3>
            @forelse ($order->payments as $payment)
                <a href="{{ route('admin.payments.show', $payment) }}" class="mt-3 flex items-center justify-between gap-3 rounded-xl px-3 py-2.5 text-sm ring-1 ring-ink/[0.06] transition hover:bg-[#faf8f4]">
                    <span>
                        <span class="font-semibold tabular-nums">{{ \App\Models\Order::money($payment->amount) }}</span> · {{ $payment->method_label }}
                        <span class="block text-xs text-smoke">{{ ($payment->paid_at ?? $payment->created_at)->format('j M Y, g:i a') }}</span>
                    </span>
                    <x-admin.status-badge :tone="$payment->status_tone" :label="$payment->status_label" />
                </a>
            @empty
                <p class="mt-2 text-sm text-smoke">No payment recorded yet.</p>
            @endforelse
        </section>
    </aside>
</div>
@endsection
