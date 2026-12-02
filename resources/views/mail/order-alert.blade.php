<x-mail::message>
# New order {{ $order->number }}

**{{ $order->customer_name }}** · {{ $order->customer_email }} · {{ $order->customer_phone }}

@include('mail._items')

**Payment:** {{ $order->payment_label }} — {{ $order->payment_status_label }}

**Deliver to:** {{ implode(', ', $order->address_lines) }}

@if ($order->notes)
**Notes:** {{ $order->notes }}
@endif

<x-mail::button :url="route('admin.orders.show', $order)">Open in admin</x-mail::button>
</x-mail::message>
