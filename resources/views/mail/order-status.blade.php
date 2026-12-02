<x-mail::message>
# Your order is now: {{ $order->status_label }}

Hi {{ \Illuminate\Support\Str::before($order->customer_name, ' ') }}, order **{{ $order->number }}** has been updated to **{{ $order->status_label }}**.

@if ($order->payment_status === 'refunded')
Your payment of {{ \App\Models\Order::money($order->total) }} has been refunded to the original payment method. It usually reaches your account within 5–7 working days, depending on your bank.
@endif

<x-mail::button :url="route('account.orders.show', $order)">View your order</x-mail::button>

Artform 3Di
</x-mail::message>
