<x-mail::message>
# Thank you for your order

Hi {{ \Illuminate\Support\Str::before($order->customer_name, ' ') }}, we’ve received order **{{ $order->number }}**.

@include('mail._items')

**Payment:** {{ $order->payment_label }} — {{ $order->payment_status_label }}

**Delivering to:** {{ $order->customer_name }}, {{ implode(', ', $order->address_lines) }}

We’ll confirm the finish and dispatch details with you. You can follow the order status in your account.

<x-mail::button :url="route('account.orders.show', $order)">View your order</x-mail::button>

Questions? Reply to this email or WhatsApp us on {{ config('artform.contact.phone') }}.

Artform 3Di
</x-mail::message>
