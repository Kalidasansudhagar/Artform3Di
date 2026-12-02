{{--
    App-style bottom navigation on phones and tablets for signed-in customers:
    Home · Shop · Wishlist · Cart · Account. Hidden on desktop (lg and up).
--}}
@php
    $items = [
        ['home', 'Home', 'house', route('home')],
        ['shop', 'Shop', 'store', route('shop.index')],
        ['wishlist', 'Wishlist', 'heart', route('account').'#wishlist'],
        ['cart', 'Cart', 'shopping-bag', route('cart.index')],
        ['account', 'Account', 'user-round', route('account')],
    ];
    $unread = auth()->user()?->unreadNotifications()->count() ?? 0;
    $current = match (true) {
        request()->routeIs('home') => 'home',
        request()->routeIs('shop.*') => 'shop',
        request()->routeIs('cart.*', 'checkout', 'checkout.*') => 'cart',
        request()->routeIs('account', 'account.*') => 'account',
        default => null,
    };
@endphp

<nav class="fixed inset-x-0 bottom-0 z-[60] border-t border-ink/10 bg-paper/95 pb-[env(safe-area-inset-bottom)] backdrop-blur-xl lg:hidden"
     aria-label="Quick navigation"
     x-data="{
        current: @js($current),
        sync() { if (@js(request()->routeIs('account'))) this.current = location.hash === '#wishlist' ? 'wishlist' : 'account' },
     }"
     x-init="sync()" @hashchange.window="sync()"
     x-show="!$store.ui.locked" x-transition.opacity>
    <ul class="mx-auto grid h-16 max-w-xl grid-cols-5">
        @foreach ($items as [$key, $label, $icon, $url])
            <li>
                <a href="{{ $url }}" data-tab="{{ $key }}"
                   :class="current === '{{ $key }}' ? 'text-ink' : 'text-ink/55'"
                   :aria-current="current === '{{ $key }}' ? 'page' : null"
                   @class(['relative flex h-full flex-col items-center justify-center gap-1 text-[11px] font-medium transition hover:text-ink', 'text-ink' => $current === $key, 'text-ink/55' => $current !== $key])>
                    <span x-cloak x-show="current === '{{ $key }}'" aria-hidden="true" class="absolute top-0 h-0.5 w-8 rounded-full bg-brass"></span>
                    <span class="relative">
                        @if ($key === 'account')
                            <span class="flex h-[22px] w-[22px] items-center justify-center rounded-full bg-brass text-[9px] font-semibold text-ink">{{ auth()->user()->initials }}</span>
                        @else
                            <x-icon :name="$icon" class="text-[21px]" />
                        @endif
                        @if ($key === 'cart')
                            <span x-cloak x-show="$store.ui.bagCount" x-text="$store.ui.bagCount"
                                  class="absolute -top-1.5 -right-2.5 flex h-[18px] min-w-[18px] items-center justify-center rounded-full bg-brass px-1 text-[10px] font-semibold text-ink tabular-nums"></span>
                        @elseif ($key === 'account' && $unread)
                            <span class="absolute -top-1.5 -right-2.5 flex h-[18px] min-w-[18px] items-center justify-center rounded-full bg-brass px-1 text-[10px] font-semibold text-ink tabular-nums" aria-label="{{ $unread }} unread notifications">{{ $unread > 9 ? '9+' : $unread }}</span>
                        @elseif ($key === 'wishlist')
                            <span x-cloak x-show="$store.ui.wishlist.length" x-text="$store.ui.wishlist.length"
                                  class="absolute -top-1.5 -right-2.5 flex h-[18px] min-w-[18px] items-center justify-center rounded-full bg-ink px-1 text-[10px] font-semibold text-paper tabular-nums"></span>
                        @endif
                    </span>
                    {{ $label }}
                </a>
            </li>
        @endforeach
    </ul>
</nav>
