<x-mail::table>
| Item | Qty | Total |
|:-----|:---:|------:|
@foreach ($order->items as $item)
| {{ $item->product_name }}@if ($item->options_label) ({{ $item->options_label }})@endif | {{ $item->quantity }} | {{ \App\Models\Order::money($item->line_total) }} |
@endforeach
| Subtotal | | {{ \App\Models\Order::money($order->subtotal) }} |
| Shipping | | {{ $order->shipping ? \App\Models\Order::money($order->shipping) : 'Free' }} |
| **Total** | | **{{ \App\Models\Order::money($order->total) }}** |
</x-mail::table>
