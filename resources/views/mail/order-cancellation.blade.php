<x-mail::message>
# Cancellation requested — {{ $order->number }}

**{{ $order->customer_name }}** ({{ $order->customer_email }}, {{ $order->customer_phone }}) asked to cancel this order.

**Reason:** {{ $order->cancellation_reason ?: 'Not given' }}

**Payment:** {{ $order->payment_label }} — {{ $order->payment_status_label }} · {{ \App\Models\Order::money($order->total) }}

<x-mail::button :url="route('admin.orders.show', $order)">Review in admin</x-mail::button>
</x-mail::message>
