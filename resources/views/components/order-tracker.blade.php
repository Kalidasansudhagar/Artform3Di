{{-- Order progress for customers: Placed → Confirmed → Printing → Shipped → Delivered. --}}
@props(['order'])

@php
    $steps = ['pending' => 'Placed', 'confirmed' => 'Confirmed', 'printing' => 'Printing', 'shipped' => 'Shipped', 'delivered' => 'Delivered'];
    $current = array_search($order->status, array_keys($steps), true);
@endphp

@if ($order->status === 'cancelled')
    <p {{ $attributes->class('flex items-center gap-3 bg-bone px-5 py-4 text-sm') }}><x-icon name="circle-x" class="text-[#a5503f]" /> This order was cancelled{{ $order->payment_status === 'refunded' ? ' and refunded.' : '.' }}</p>
@elseif ($current !== false)
    <ol {{ $attributes->class('grid grid-cols-5') }} aria-label="Order progress">
        @foreach (array_values($steps) as $i => $label)
            @php $done = $i <= $current; @endphp
            <li class="relative flex flex-col items-center text-center" @if ($i === $current) aria-current="step" @endif>
                @if ($i > 0)
                    <span aria-hidden="true" @class(['absolute top-[11px] right-1/2 h-0.5 w-full', 'bg-brass' => $done, 'bg-ink/10' => ! $done])></span>
                @endif
                <span @class([
                    'relative z-10 flex h-6 w-6 items-center justify-center rounded-full text-[11px]',
                    'bg-ink text-paper' => $done,
                    'bg-paper text-ink/40 ring-1 ring-ink/15' => ! $done,
                ])>
                    @if ($done)<x-icon name="check" />@else{{ $i + 1 }}@endif
                </span>
                <span @class(['mt-2 text-[11px] leading-tight sm:text-xs', 'font-semibold text-ink' => $i === $current, 'text-ink/60' => $i !== $current])>{{ $label }}</span>
            </li>
        @endforeach
    </ol>
@endif
