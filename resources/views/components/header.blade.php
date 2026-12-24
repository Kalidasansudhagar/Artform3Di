{{-- Theme describes the page area behind the header: "dark" heroes get light text, "light" pages get dark text. --}}
@props(['theme' => 'dark', 'solid' => false])

@php
    $links = [
        ['label' => 'Home', 'route' => 'home', 'match' => 'home'],
        ['label' => 'Services', 'route' => 'services', 'match' => ['services', 'services.*', 'corporate'],
            'children' => collect(\App\Support\Services::all())->map(fn ($s) => [$s['short'], $s['url']])->values()->push(['Corporate & Bulk Orders', route('corporate')])->all()],
        ['label' => 'Shop', 'route' => 'shop.index', 'match' => ['shop.*', 'cart.*', 'checkout'],
            'children' => collect(\App\Support\Catalog::collections())->map(fn ($c) => [$c['title'], $c['url']])->prepend(['All products', route('shop.index')])->all()],
        ['label' => 'Projects', 'route' => 'projects.index', 'match' => 'projects.*'],
        ['label' => 'About Us', 'route' => 'about', 'match' => ['about', 'facility', 'quality'],
            'children' => [['About Artform 3Di', route('about')], ['Our Facility & Capabilities', route('facility')], ['Quality & Materials', route('quality')]]],
        ['label' => 'Contact Us', 'route' => 'contact', 'match' => 'contact'],
    ];
@endphp

<header x-data="siteHeader" :class="{ 'is-scrolled': scrolled || $store.ui.menuOpen || {{ $solid ? 'true' : 'false' }}, 'is-hidden': hidden }" class="site-header site-header--{{ $theme }}">
    <div class="container-x flex h-[var(--header-h)] items-center justify-between gap-6">
        <a href="{{ route('home') }}" class="relative z-10" aria-label="ARTFORM 3Di — home">
            <x-logo :tone="$theme === 'light' ? 'dark' : 'light'" />
        </a>

        <nav class="hidden items-center gap-7 lg:flex xl:gap-9" aria-label="Primary">
            @foreach ($links as $link)
                @php $active = request()->routeIs(...(array) $link['match']); @endphp
                @if (isset($link['children']))
                    <div class="relative" x-data="{ open: false }" @mouseenter="open = true" @mouseleave="open = false" @focusin="open = true" @focusout="if (!$el.contains($event.relatedTarget)) open = false" @keydown.escape="open = false">
                        <a href="{{ route($link['route']) }}" @class(['nav-link inline-flex items-center gap-1', 'is-active' => $active]) @if ($active) aria-current="page" @endif :aria-expanded="open">
                            {{ $link['label'] }} <x-icon name="chevron-down" class="text-[11px] transition-transform duration-300" ::class="open && 'rotate-180'" />
                        </a>
                        <div x-cloak x-show="open" x-transition.opacity.duration.200ms class="absolute top-full left-1/2 z-10 -translate-x-1/2 pt-4">
                            <ul class="min-w-[17rem] bg-paper p-2 text-ink shadow-2xl ring-1 ring-ink/10">
                                @foreach ($link['children'] as [$label, $url])
                                    <li><a href="{{ $url }}" class="block px-4 py-2.5 text-[13px] whitespace-nowrap text-ink/75 transition hover:bg-bone hover:text-ink">{{ $label }}</a></li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                @else
                    <a href="{{ route($link['route']) }}" @class(['nav-link', 'is-active' => $active]) @if ($active) aria-current="page" @endif>{{ $link['label'] }}</a>
                @endif
            @endforeach
        </nav>

        {{-- On the account page phones use the bottom tab bar, so search, bag and menu are hidden there. --}}
        @php $phoneDashboard = request()->routeIs('account') ? 'max-lg:hidden' : ''; @endphp
        <div class="-mr-2 flex items-center">
            <x-button :href="route('contact').'#enquiry'" variant="brass" size="sm" icon="arrow-right" class="mr-2 hidden xl:inline-flex">Get a Quote</x-button>
            <button type="button" class="icon-btn {{ $phoneDashboard }}" @click="$store.ui.openSearch()" aria-label="Search">
                <x-icon name="search" />
            </button>
            @auth
                @php $unreadNotes = auth()->user()->unreadNotifications()->count(); @endphp
                <a href="{{ route('account') }}#notifications" class="icon-btn relative" aria-label="Notifications{{ $unreadNotes ? ' ('.$unreadNotes.' unread)' : '' }}">
                    <x-icon name="bell" />
                    @if ($unreadNotes)<span class="bag-count">{{ $unreadNotes > 9 ? '9+' : $unreadNotes }}</span>@endif
                </a>
                <a href="{{ route('account') }}" class="icon-btn" aria-label="My account — {{ auth()->user()->name }}" title="{{ auth()->user()->name }}">
                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-brass text-[12px] font-semibold tracking-wide text-ink">{{ auth()->user()->initials }}</span>
                </a>
            @else
                <button type="button" class="icon-btn" @click="$store.ui.account()" aria-label="Account">
                    <x-icon name="user-round" />
                </button>
            @endauth
            <a href="{{ route('cart.index') }}" class="icon-btn {{ $phoneDashboard }}" aria-label="Shopping bag">
                <x-icon name="shopping-bag" />
                <span x-cloak x-show="$store.ui.bagCount" x-text="$store.ui.bagCount" class="bag-count"></span>
            </a>
            <button type="button" class="icon-btn lg:hidden {{ $phoneDashboard }}" @click="$store.ui.menuOpen = true" aria-label="Open menu" :aria-expanded="$store.ui.menuOpen" aria-controls="mobile-menu">
                <x-icon name="menu" />
            </button>
        </div>
    </div>
</header>

{{-- Mobile navigation --}}
<div id="mobile-menu" x-cloak x-show="$store.ui.menuOpen" class="fixed inset-0 z-[60] lg:hidden" role="dialog" aria-modal="true" aria-label="Menu">
    <div x-show="$store.ui.menuOpen" x-transition.opacity.duration.500ms class="absolute inset-0 bg-ink/60 backdrop-blur-sm" @click="$store.ui.menuOpen = false"></div>

    <div x-show="$store.ui.menuOpen"
         x-transition:enter="transition duration-700 ease-[var(--ease-expo)]" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0"
         x-transition:leave="transition duration-500 ease-[var(--ease-silk)]" x-transition:leave-start="translate-x-0" x-transition:leave-end="translate-x-full"
         x-trap="$store.ui.menuOpen"
         class="absolute inset-y-0 right-0 flex w-full max-w-md flex-col bg-ink text-bone">
        <div class="flex h-[var(--header-h)] items-center justify-between px-5 sm:px-8">
            <x-logo tone="light" />
            <button type="button" class="icon-btn -mr-2" @click="$store.ui.menuOpen = false" aria-label="Close menu">
                <x-icon name="x" />
            </button>
        </div>

        <nav class="flex-1 overflow-y-auto px-5 pt-6 sm:px-8" aria-label="Mobile">
            <ul class="border-t border-bone/10">
                @foreach ($links as $i => $link)
                    @php $active = request()->routeIs(...(array) $link['match']); @endphp
                    <li class="border-b border-bone/10"
                        x-show="$store.ui.menuOpen"
                        x-transition:enter="transition duration-700 ease-[var(--ease-expo)]"
                        x-transition:enter-start="opacity-0 translate-x-8"
                        x-transition:enter-end="opacity-100 translate-x-0"
                        style="transition-delay: {{ 120 + $i * 60 }}ms">
                        <a href="{{ route($link['route']) }}" @if ($active) aria-current="page" @endif
                           class="group flex items-baseline gap-5 py-5">
                            <span class="font-mono text-[11px] text-brass">0{{ $i + 1 }}</span>
                            <span @class(['display text-4xl transition-colors', 'text-brass-soft' => $active])>{{ $link['label'] }}</span>
                            <x-icon name="arrow-up-right" class="ml-auto self-center text-lg opacity-40 transition group-hover:rotate-45 group-hover:opacity-100" />
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>

        <div class="space-y-5 px-5 pt-8 pb-[max(2rem,env(safe-area-inset-bottom))] text-sm text-bone/70 sm:px-8">
            <x-button :href="route('contact').'#enquiry'" variant="brass" class="w-full">Get a Quote</x-button>
            <div class="flex gap-3">
                <button type="button" class="btn btn-outline-light btn-sm flex-1" @click="$store.ui.openSearch()"><x-icon name="search" /> <span>Search</span></button>
                @auth
                    <a href="{{ route('account') }}" class="btn btn-outline-light btn-sm flex-1"><x-icon name="user-round" /> <span>Account</span></a>
                @else
                    <button type="button" class="btn btn-outline-light btn-sm flex-1" @click="$store.ui.account()"><x-icon name="user-round" /> <span>Account</span></button>
                @endauth
            </div>
            <x-contact-detail key="email" label="Email" class="block" />
            <x-social-links class="text-bone" />
        </div>
    </div>
</div>
