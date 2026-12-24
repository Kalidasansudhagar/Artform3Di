@extends('layouts.app')

@section('title', 'My Account')
@section('description', 'Your ARTFORM 3Di account — orders, wishlist, addresses and details.')
@section('header_theme', 'light')

@php
    $address = $user->address ?? [];
    $firstName = \Illuminate\Support\Str::of($user->name)->before(' ');
    $startTab = match (true) {
        $errors->hasBag('address') => 'addresses',
        $errors->hasBag('details'), $errors->hasBag('password') => 'details',
        default => null,
    };
    $fieldErrors = fn (string $bag) => collect($errors->getBag($bag)->toArray())->map(fn ($m) => $m[0])->all();
    $savedAddresses = $user->savedAddresses();
    $blankAddress = ['label' => '', 'full_name' => $user->name, 'phone' => (string) $user->phone, 'line1' => '', 'line2' => '', 'city' => '', 'state' => '', 'postcode' => ''];
    // After a failed save, reopen the form with what was typed.
    $addressForm = $errors->hasBag('address')
        ? collect($blankAddress)->map(fn ($v, $f) => old($f, $v))->all()
        : $blankAddress;
    $tabs = [
        'overview' => ['Overview', 'layout-dashboard'],
        'notifications' => ['Notifications', 'bell'],
        'orders' => ['Orders', 'package'],
        'payments' => ['Payments', 'credit-card'],
        'quotes' => ['My quotes', 'file-text'],
        'wishlist' => ['Wishlist', 'heart'],
        'addresses' => ['Addresses', 'map-pin'],
        'details' => ['Account details', 'user-round'],
    ];
@endphp

@section('content')
<section class="bg-paper pt-[calc(var(--header-h)+2rem)] pb-24 sm:pt-[calc(var(--header-h)+4rem)] lg:pb-32"
         x-data="{ tab: @js($startTab ?? 'overview'), open(t) { this.tab = t; history.replaceState(null, '', '#' + t); } }"
         x-init="const h = location.hash.slice(1); if (!@js($startTab) && @js(array_keys($tabs)).includes(h)) tab = h"
         @hashchange.window="const h = location.hash.slice(1); if (@js(array_keys($tabs)).includes(h)) tab = h">
    <div class="container-x">
        <div class="flex flex-col gap-4 border-b border-ink/10 pb-8 sm:gap-8 sm:pb-12 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <p class="eyebrow text-smoke" data-reveal>My Account</p>
                <h1 class="display mt-6 text-display-2" data-split data-split-immediate data-delay="0.2">Welcome back, <em>{{ $firstName }}.</em></h1>
            </div>
            <p class="max-w-md text-sm leading-relaxed break-all text-ink/60" data-reveal data-delay="0.4">Signed in as <span class="text-ink">{{ $user->email }}</span></p>
        </div>



        <div class="mt-6 grid gap-8 sm:mt-12 lg:grid-cols-12 lg:gap-16">
            {{-- Navigation (scrolling pills on phones, sidebar on desktop) --}}
            <nav class="min-w-0 lg:col-span-3" aria-label="Account">
                <ul x-ref="tabRow" class="-mx-5 flex snap-x scroll-px-5 gap-2 overflow-x-auto overscroll-x-contain px-5 py-1 [scrollbar-width:none] max-lg:relative max-lg:[mask-image:linear-gradient(to_right,transparent,#000_1.25rem,#000_calc(100%-2.5rem),transparent)] sm:-mx-8 sm:scroll-px-8 sm:px-8 [&::-webkit-scrollbar]:hidden lg:mx-0 lg:flex-col lg:gap-1 lg:border lg:border-ink/10 lg:bg-white/60 lg:p-2 lg:shadow-[0_1px_2px_rgba(10,10,10,0.04)] lg:sticky lg:top-[calc(var(--header-h)+2rem)]" role="tablist">
                    @foreach ($tabs as $key => [$label, $icon])
                        <li class="shrink-0 snap-start">
                            <button type="button" role="tab" @click="open('{{ $key }}')" :aria-selected="tab === '{{ $key }}'"
                                    x-effect="if (tab === '{{ $key }}' && window.innerWidth < 1024) { const row = $refs.tabRow; row.scrollTo({ left: $el.offsetLeft - (row.clientWidth - $el.offsetWidth) / 2, behavior: 'smooth' }) }"
                                    :class="tab === '{{ $key }}' ? 'bg-ink text-paper' : 'text-ink/70 ring-1 ring-ink/10 hover:bg-ink/5 hover:text-ink lg:ring-0'"
                                    class="flex w-full items-center gap-2.5 rounded-full px-4 py-2.5 text-sm font-medium whitespace-nowrap transition lg:gap-3 lg:rounded-none lg:px-5 lg:py-4">
                                <x-icon :name="$icon" /> {{ $label }}
                                @if ($key === 'notifications' && ($unread = $notifications->whereNull('read_at')->count()))
                                    <span class="ml-auto flex h-5 min-w-5 items-center justify-center rounded-full bg-brass px-1.5 text-[10px] font-semibold text-ink tabular-nums">{{ $unread }}</span>
                                @endif
                            </button>
                        </li>
                    @endforeach
                    <li class="shrink-0 snap-start lg:mt-2 lg:border-t lg:border-ink/10 lg:pt-2">
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="flex w-full items-center gap-2.5 rounded-full px-4 py-2.5 text-sm font-medium whitespace-nowrap text-ink/70 ring-1 ring-ink/10 transition hover:text-[#a5503f] lg:gap-3 lg:px-5 lg:py-4 lg:ring-0">
                                <x-icon name="log-out" /> Sign out
                            </button>
                        </form>
                    </li>
                </ul>
            </nav>

            <div class="min-w-0 lg:col-span-9">
                {{-- Overview --}}
                <div x-show="tab === 'overview'" role="tabpanel">
                    @php $awaitingPayment = $orders->filter->needsPayment(); @endphp
                    @foreach ($awaitingPayment as $due)
                        <div class="mb-4 flex flex-col gap-3 border border-[#a5503f]/25 bg-[#a5503f]/[0.06] px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                            <p class="text-sm"><span class="font-semibold">Payment pending — order {{ $due->number }}</span><br class="sm:hidden"> <span class="text-ink/65">{{ \App\Models\Order::money($due->total) }} · {{ $due->payment_status === 'failed' ? 'last attempt failed' : 'not paid yet' }}</span></p>
                            <x-button :href="route('checkout.pay', $due)" variant="dark" size="sm" icon="credit-card">Pay now</x-button>
                        </div>
                    @endforeach
                    @php $latest = $notifications->whereNull('read_at')->take(2); @endphp
                    @if ($latest->isNotEmpty())
                        <div class="mb-6 grid gap-px border border-brass/30 bg-brass/20">
                            @foreach ($latest as $note)
                                <a href="{{ route('account.notifications.open', $note->id) }}" class="flex items-center gap-3 bg-[#fbf6ea] px-4 py-3 text-sm transition hover:bg-bone">
                                    <x-icon :name="$note->data['icon'] ?? 'bell'" class="shrink-0 text-brass" />
                                    <span class="min-w-0 flex-1 truncate"><span class="font-semibold">{{ $note->data['title'] ?? 'Update' }}</span></span>
                                    <x-icon name="arrow-right" class="shrink-0" />
                                </a>
                            @endforeach
                        </div>
                    @endif
                    <div class="grid grid-cols-2 gap-px border border-ink/10 bg-ink/10 sm:grid-cols-4">
                        @foreach ([['Orders', (string) $orders->count(), 'package', 'orders'], ['My quotes', (string) $enquiries->count(), 'file-text', 'quotes'], ['Saved pieces', null, 'heart', 'wishlist'], ['Addresses', (string) count($user->savedAddresses()), 'map-pin', 'addresses']] as [$label, $value, $icon, $target])
                            <button type="button" @click="open('{{ $target }}')" class="group bg-paper p-4 text-left transition hover:bg-bone sm:p-7">
                                <x-icon :name="$icon" class="text-lg text-brass sm:text-xl" />
                                <p class="display mt-3 text-4xl tabular-nums sm:mt-6 sm:text-5xl" @if (! $value) x-text="$store.ui.wishlist.length" @endif>{{ $value ?? '0' }}</p>
                                <p class="mt-1 flex items-center justify-between text-xs text-ink/60 sm:mt-2 sm:text-sm">{{ $label }} <x-icon name="arrow-right" class="transition group-hover:translate-x-1" /></p>
                            </button>
                        @endforeach
                    </div>

                    <div class="mt-4 grid grid-cols-2 gap-3 sm:hidden">
                        <x-button :href="route('shop.index')" variant="dark" size="sm" icon="shopping-bag">Shop</x-button>
                        <x-button :href="route('contact').'#enquiry'" variant="outline-dark" size="sm" icon="arrow-right">Get a quote</x-button>
                    </div>

                    <div class="mt-12 sm:mt-16">
                        <div class="flex items-end justify-between gap-6">
                            <h2 class="display text-3xl">Recent orders</h2>
                            <button type="button" @click="open('orders')" class="link-line text-xs font-semibold tracking-[0.14em] uppercase">View all</button>
                        </div>
                        @if ($orders->isEmpty())
                            <div class="mt-6 border border-dashed border-ink/15 px-6 py-10 text-center text-sm text-ink/60">You haven’t placed an order yet.</div>
                        @else
                            @php $list = $orders->take(3); @endphp
                            <div class="mt-6 grid gap-px border border-ink/10 bg-ink/10">
                            @foreach ($list as $order)
                                <a href="{{ route('account.orders.show', $order) }}" class="group grid grid-cols-[1fr_auto] items-center gap-x-4 gap-y-1 bg-paper px-4 py-4 transition hover:bg-bone sm:flex sm:gap-x-6 sm:px-6 sm:py-5">
                                    <div class="min-w-0 sm:flex-1">
                                        <p class="font-semibold">Order {{ $order->number }}</p>
                                        <p class="mt-1 text-sm text-ink/60">{{ $order->created_at->format('j M Y') }} · {{ $order->items->sum('quantity') }} {{ \Illuminate\Support\Str::plural('item', $order->items->sum('quantity')) }}</p>
                                    </div>
                                    <span class="text-right tabular-nums sm:order-last sm:w-24">{{ \App\Models\Order::money($order->total) }}</span>
                                    <span class="mono text-brass">{{ $order->status_label }}@if ($order->needsPayment()) <span class="text-[#a5503f]">· payment pending</span>@endif</span>
                                    <x-icon name="arrow-right" class="justify-self-end transition group-hover:translate-x-1 sm:order-last" />
                                </a>
                            @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="mt-16">
                        <h2 class="display text-3xl">You may like</h2>
                        <div class="mt-8 grid gap-x-6 gap-y-12 sm:grid-cols-2 xl:grid-cols-3">
                            @foreach ($suggestions as $product)
                                <x-product-card :product="$product" />
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- Notifications --}}
                <div x-cloak x-show="tab === 'notifications'" role="tabpanel">
                    <div class="flex items-end justify-between gap-6">
                        <h2 class="display text-4xl">Notifications</h2>
                        @if ($notifications->whereNull('read_at')->isNotEmpty())
                            <form method="POST" action="{{ route('account.notifications.read') }}">
                                @csrf
                                <button type="submit" class="link-line text-xs font-semibold tracking-[0.14em] uppercase">Mark all read</button>
                            </form>
                        @endif
                    </div>
                    @if ($notifications->isEmpty())
                        <div class="mt-8 flex flex-col items-center border border-dashed border-ink/15 px-6 py-16 text-center sm:py-20">
                            <x-icon name="bell" class="text-3xl text-brass" />
                            <p class="display mt-6 text-3xl">You’re all caught up</p>
                            <p class="mt-3 max-w-sm text-sm leading-relaxed text-ink/60">Updates about your orders, payments and quote requests will appear here.</p>
                        </div>
                    @else
                        <ul class="mt-8 grid gap-px border border-ink/10 bg-ink/10">
                            @foreach ($notifications as $note)
                                <li>
                                    <a href="{{ route('account.notifications.open', $note->id) }}" @class(['flex items-start gap-4 px-4 py-4 transition hover:bg-bone sm:px-6 sm:py-5', 'bg-paper' => $note->read_at, 'bg-[#fbf6ea]' => ! $note->read_at])>
                                        <span @class(['mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-full', 'bg-ink text-brass-soft' => ! $note->read_at, 'bg-ink/[0.06] text-ink/60' => $note->read_at])><x-icon :name="$note->data['icon'] ?? 'bell'" /></span>
                                        <span class="min-w-0 flex-1">
                                            <span class="flex items-start justify-between gap-3">
                                                <span @class(['text-[15px]', 'font-semibold' => ! $note->read_at])>{{ $note->data['title'] ?? 'Update' }}</span>
                                                @unless ($note->read_at)<span class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-brass" aria-label="Unread"></span>@endunless
                                            </span>
                                            <span class="mt-1 block text-sm leading-relaxed text-ink/65">{{ $note->data['body'] ?? '' }}</span>
                                            <span class="mt-1.5 block text-xs text-smoke">{{ $note->created_at->diffForHumans() }}</span>
                                        </span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>

                {{-- Orders --}}
                <div x-cloak x-show="tab === 'orders'" role="tabpanel">
                    <h2 class="display text-4xl">Orders</h2>
                    @if ($orders->isEmpty())
                        <div class="mt-8 flex flex-col items-center border border-dashed border-ink/15 px-6 py-20 text-center">
                            <x-icon name="package" class="text-3xl text-brass" />
                            <p class="display mt-6 text-3xl">No orders yet</p>
                            <p class="mt-3 max-w-sm text-sm leading-relaxed text-ink/60">When you order a piece or commission a project, you’ll be able to follow it here — from printing to delivery.</p>
                            <x-button :href="route('shop.index')" variant="dark" class="mt-8">Explore the collection</x-button>
                        </div>
                    @else
                        @php $list = $orders; @endphp
                        <div class="mt-8 grid gap-px border border-ink/10 bg-ink/10">
                            @foreach ($list as $order)
                                <a href="{{ route('account.orders.show', $order) }}" class="group grid grid-cols-[1fr_auto] items-center gap-x-4 gap-y-1 bg-paper px-4 py-4 transition hover:bg-bone sm:flex sm:gap-x-6 sm:px-6 sm:py-5">
                                    <div class="min-w-0 sm:flex-1">
                                        <p class="font-semibold">Order {{ $order->number }}</p>
                                        <p class="mt-1 text-sm text-ink/60">{{ $order->created_at->format('j M Y') }} · {{ $order->items->sum('quantity') }} {{ \Illuminate\Support\Str::plural('item', $order->items->sum('quantity')) }}</p>
                                    </div>
                                    <span class="text-right tabular-nums sm:order-last sm:w-24">{{ \App\Models\Order::money($order->total) }}</span>
                                    <span class="mono text-brass">{{ $order->status_label }}@if ($order->needsPayment()) <span class="text-[#a5503f]">· payment pending</span>@endif</span>
                                    <x-icon name="arrow-right" class="justify-self-end transition group-hover:translate-x-1 sm:order-last" />
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>

                {{-- Payments --}}
                <div x-cloak x-show="tab === 'payments'" role="tabpanel">
                    <h2 class="display text-4xl">Payments</h2>
                    @if ($payments->isEmpty())
                        <div class="mt-8 flex flex-col items-center border border-dashed border-ink/15 px-6 py-16 text-center sm:py-20">
                            <x-icon name="credit-card" class="text-3xl text-brass" />
                            <p class="display mt-6 text-3xl">No payments yet</p>
                            <p class="mt-3 max-w-sm text-sm leading-relaxed text-ink/60">Online payments and cash-on-delivery payments for your orders will appear here.</p>
                        </div>
                    @else
                        <ul class="mt-8 grid gap-px border border-ink/10 bg-ink/10">
                            @foreach ($payments as $payment)
                                <li class="bg-paper px-4 py-4 sm:px-6 sm:py-5">
                                    <div class="flex flex-wrap items-start justify-between gap-x-6 gap-y-1">
                                        <div class="min-w-0">
                                            <p class="font-semibold tabular-nums">{{ \App\Models\Order::money($payment->amount) }}
                                                <span @class(['mono ml-2', 'text-[#5f7a55]' => $payment->status === 'captured', 'text-[#a5503f]' => $payment->status === 'failed', 'text-brass' => ! in_array($payment->status, ['captured', 'failed'], true)])>{{ $payment->status_label }}</span>
                                            </p>
                                            <p class="mt-1 text-sm text-ink/60">
                                                {{ $payment->method_label }}@if ($payment->method_detail) · {{ $payment->method_detail }}@endif
                                                · {{ ($payment->paid_at ?? $payment->created_at)->format('j M Y, g:i a') }}
                                            </p>
                                        </div>
                                        @if ($payment->order)
                                            <a href="{{ route('account.orders.show', $payment->order) }}" class="link-line is-static text-sm text-ink">Order {{ $payment->order->number }}</a>
                                        @endif
                                    </div>
                                    @if ($payment->status === 'failed' && $payment->error_description)
                                        <p class="mt-2 text-sm text-[#a5503f]">Reason: {{ $payment->error_description }}</p>
                                    @endif
                                    @if ($payment->status === 'refunded')
                                        <p class="mt-2 text-sm text-ink/60">Refunded {{ \App\Models\Order::money($payment->refunded_amount ?: $payment->amount) }} to the original payment method.</p>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>

                {{-- My quotes (enquiries sent with this email) --}}
                <div x-cloak x-show="tab === 'quotes'" role="tabpanel">
                    <div class="flex items-end justify-between gap-6">
                        <h2 class="display text-4xl">My quotes</h2>
                        <x-button :href="route('contact').'#enquiry'" variant="outline-dark" size="sm" icon="plus">New request</x-button>
                    </div>
                    @if ($enquiries->isEmpty())
                        <div class="mt-8 flex flex-col items-center border border-dashed border-ink/15 px-6 py-16 text-center sm:py-20">
                            <x-icon name="file-text" class="text-3xl text-brass" />
                            <p class="display mt-6 text-3xl">No quote requests yet</p>
                            <p class="mt-3 max-w-sm text-sm leading-relaxed text-ink/60">Send us your idea, drawing or 3D file and follow the quotation here.</p>
                            <x-button :href="route('contact').'#enquiry'" variant="dark" class="mt-8">Request a quote</x-button>
                        </div>
                    @else
                        <ul class="mt-8 grid gap-px border border-ink/10 bg-ink/10">
                            @foreach ($enquiries as $enquiry)
                                <li class="bg-paper px-4 py-5 sm:px-6">
                                    <div class="flex flex-wrap items-start justify-between gap-x-6 gap-y-2">
                                        <div class="min-w-0">
                                            <p class="font-semibold">{{ $enquiry->subject }}</p>
                                            <p class="mt-1 text-sm text-ink/60">Sent {{ $enquiry->created_at->format('j M Y') }}@if ($enquiry->product) · {{ $enquiry->product->name }}@endif @if ($enquiry->attachments) · {{ count($enquiry->attachments) }} {{ \Illuminate\Support\Str::plural('file', count($enquiry->attachments)) }}@endif</p>
                                        </div>
                                        <span class="mono text-brass">{{ $enquiry->customer_status }}</span>
                                    </div>
                                    <p class="mt-3 line-clamp-2 text-sm leading-relaxed text-ink/70">{{ $enquiry->message }}</p>
                                    @foreach ($enquiry->replies as $reply)
                                        <div class="mt-3 border-l-2 border-brass bg-bone px-4 py-3">
                                            <p class="text-xs text-smoke"><span class="font-semibold text-ink">Reply from Artform 3Di</span> · {{ $reply->created_at->format('j M Y') }}@if ($reply->attachments) · {{ count($reply->attachments) }} {{ \Illuminate\Support\Str::plural('file', count($reply->attachments)) }} in your email @endif</p>
                                            <p class="mt-1.5 text-sm leading-relaxed whitespace-pre-line text-ink/80">{{ $reply->body }}</p>
                                        </div>
                                    @endforeach
                                </li>
                            @endforeach
                        </ul>
                        <p class="mt-4 text-xs text-ink/55">We reply by email, phone or WhatsApp with your quotation.@if ($wa = \App\Support\Contact::whatsappUrl()) Questions? <a href="{{ $wa }}" target="_blank" rel="noopener" class="underline">WhatsApp us</a>.@endif</p>
                    @endif
                </div>

                {{-- Wishlist --}}
                <div x-cloak x-show="tab === 'wishlist'" role="tabpanel" x-data="{ all: @js($wishlistProducts), get saved() { return this.all.filter((p) => $store.ui.wishlist.includes(p.slug)); } }">
                    <h2 class="display text-4xl">Wishlist</h2>
                    <div x-show="saved.length" class="mt-8 grid gap-x-6 gap-y-10 sm:grid-cols-2 xl:grid-cols-3">
                        <template x-for="p in saved" :key="p.slug">
                            <article>
                                <a :href="p.url" class="media-frame block aspect-[4/5]"><img :src="p.image_url" :alt="p.name" class="absolute inset-0 h-full w-full object-cover" width="1200" height="1500"></a>
                                <div class="mt-4 flex items-start justify-between gap-4">
                                    <div>
                                        <p class="text-[11px] tracking-[0.18em] text-smoke uppercase" x-text="p.category_name"></p>
                                        <h3 class="display mt-2 text-2xl leading-tight"><a :href="p.url" x-text="p.name"></a></h3>
                                    </div>
                                    <p class="shrink-0 pt-6 text-sm tabular-nums" x-text="p.price_label"></p>
                                </div>
                                <button type="button" class="link-line mt-3 text-xs font-semibold tracking-[0.14em] uppercase" @click="$store.ui.toggleWish(p.slug)">Remove</button>
                            </article>
                        </template>
                    </div>
                    <div x-show="!saved.length" class="mt-8 flex flex-col items-center border border-dashed border-ink/15 px-6 py-20 text-center">
                        <x-icon name="heart" class="text-3xl text-brass" />
                        <p class="display mt-6 text-3xl">Your wishlist is empty</p>
                        <p class="mt-3 max-w-sm text-sm leading-relaxed text-ink/60">Tap the heart on any piece to save it here for later.</p>
                        <x-button :href="route('shop.index')" variant="dark" class="mt-8">Browse pieces</x-button>
                    </div>
                </div>

                {{-- Addresses (several; the first is the default used at checkout) --}}
                <div x-cloak x-show="tab === 'addresses'" role="tabpanel"
                     x-data="{
                        adding: @js($errors->hasBag('address')),
                        editId: @js($errors->hasBag('address') ? (string) old('address_id', '') : ''),
                        blank: @js($blankAddress),
                        form: @js($addressForm),
                        errors: @js($fieldErrors('address')),
                        showPassword: false,
                        openForm(a = {}) { this.editId = a.id ?? ''; this.form = { ...this.blank, ...a }; this.errors = {}; this.adding = true; this.$nextTick(() => this.$refs.addrForm.scrollIntoView({ behavior: 'smooth', block: 'start' })) },
                     }">
                    <div class="flex items-end justify-between gap-6">
                        <div>
                            <h2 class="display text-4xl">Addresses</h2>
                            @if ($savedAddresses)
                                <p class="mt-2 text-sm text-ink/60">{{ count($savedAddresses) }} of {{ \App\Models\User::MAX_ADDRESSES }} saved · the default is filled in at checkout.</p>
                            @endif
                        </div>
                        @if (count($savedAddresses) < \App\Models\User::MAX_ADDRESSES)
                            <x-button variant="outline-dark" size="sm" icon="plus" x-show="!adding" @click="openForm()">Add address</x-button>
                        @endif
                    </div>

                    @if ($savedAddresses)
                        <ul x-show="!adding" class="mt-8 grid gap-4 md:grid-cols-2">
                            @foreach ($savedAddresses as $i => $saved)
                                <li @class(['flex flex-col border p-6 sm:p-8', 'border-ink bg-white/60' => $i === 0, 'border-ink/10' => $i !== 0])>
                                    <div class="flex min-h-6 items-center justify-between gap-3">
                                        <p class="mono text-smoke">{{ ($saved['label'] ?? '') !== '' ? $saved['label'] : 'Address '.($i + 1) }}</p>
                                        @if ($i === 0)
                                            <span class="rounded-full bg-ink px-2.5 py-1 text-[10px] font-semibold tracking-[0.14em] text-paper uppercase">Default</span>
                                        @endif
                                    </div>
                                    <p class="mt-4 font-semibold">{{ $saved['full_name'] ?? $user->name }}</p>
                                    <p class="mt-2 flex-1 text-sm leading-relaxed text-ink/70">
                                        {{ $saved['line1'] ?? '' }}@if (! empty($saved['line2']))<br>{{ $saved['line2'] }}@endif<br>
                                        {{ $saved['city'] ?? '' }}, {{ $saved['state'] ?? '' }} {{ $saved['postcode'] ?? '' }}<br>
                                        {{ $saved['phone'] ?? '' }}
                                    </p>
                                    <div class="mt-6 flex flex-wrap items-center gap-x-5 gap-y-2 border-t border-ink/10 pt-4 text-xs font-semibold tracking-[0.14em] uppercase">
                                        <button type="button" class="link-line" @click="openForm(@js($saved))">Edit</button>
                                        @if ($i !== 0)
                                            <form method="POST" action="{{ route('account.addresses.default', $saved['id']) }}">
                                                @csrf
                                                <button type="submit" class="link-line">Set as default</button>
                                            </form>
                                        @endif
                                        <form method="POST" action="{{ route('account.addresses.delete', $saved['id']) }}" class="ml-auto"
                                              @submit="if (! confirm('Delete this address?')) $event.preventDefault()">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="link-line text-[#a5503f]">Delete</button>
                                        </form>
                                    </div>
                                </li>
                            @endforeach
                            @if (count($savedAddresses) < \App\Models\User::MAX_ADDRESSES)
                                <li>
                                    <button type="button" @click="openForm()"
                                            class="flex h-full min-h-48 w-full flex-col items-center justify-center gap-3 border border-dashed border-ink/20 p-6 text-sm font-medium text-ink/60 transition hover:border-ink/40 hover:text-ink">
                                        <x-icon name="plus" class="text-xl" /> Add another address
                                    </button>
                                </li>
                            @endif
                        </ul>
                    @else
                        <div x-show="!adding" class="mt-8 flex flex-col items-center border border-dashed border-ink/15 px-6 py-20 text-center">
                            <x-icon name="map-pin" class="text-3xl text-brass" />
                            <p class="display mt-6 text-3xl">No saved addresses</p>
                            <p class="mt-3 max-w-sm text-sm leading-relaxed text-ink/60">Save your home, office or a gift address to make checkout quicker.</p>
                        </div>
                    @endif

                    <form x-ref="addrForm" x-cloak x-show="adding" x-collapse method="POST" action="{{ route('account.addresses.save') }}"
                          class="mt-8 grid scroll-mt-32 gap-x-10 gap-y-8 border border-ink/10 p-6 sm:grid-cols-2 sm:p-10" novalidate>
                        @csrf
                        <input type="hidden" name="address_id" :value="editId">
                        <p class="display text-2xl sm:col-span-2" x-text="editId ? 'Edit address' : 'New address'"></p>
                        <x-form-field name="label" label="Label (optional) — e.g. Home, Office" id-prefix="addr-" class="sm:col-span-2" />
                        <x-form-field name="full_name" label="Full name" autocomplete="name" id-prefix="addr-" />
                        <x-form-field name="phone" label="Phone" type="tel" autocomplete="tel" id-prefix="addr-" />
                        <x-form-field name="line1" label="Address line 1" autocomplete="address-line1" id-prefix="addr-" class="sm:col-span-2" />
                        <x-form-field name="line2" label="Address line 2 (optional)" autocomplete="address-line2" id-prefix="addr-" class="sm:col-span-2" />
                        <x-form-field name="city" label="City" autocomplete="address-level2" id-prefix="addr-" />
                        <x-form-field name="state" label="State" autocomplete="address-level1" id-prefix="addr-" :options="\App\Support\IndianStates::ALL" />
                        <x-form-field name="postcode" label="PIN code" autocomplete="postal-code" id-prefix="addr-" />
                        @if ($savedAddresses)
                            <label x-show="!editId" class="flex items-center gap-3 self-end text-sm text-ink/70">
                                <input type="checkbox" name="make_default" value="1" class="size-4 accent-ink"> Make this my default address
                            </label>
                        @endif
                        <div class="flex items-end gap-3 sm:col-span-2">
                            <x-button type="submit" variant="dark" icon="check">Save address</x-button>
                            <button type="button" class="link-line text-xs font-semibold tracking-[0.14em] uppercase" @click="adding = false">Cancel</button>
                        </div>
                    </form>
                </div>

                {{-- Account details --}}
                <div x-cloak x-show="tab === 'details'" role="tabpanel">
                    <h2 class="display text-4xl">Account details</h2>

                    <form x-data="{ form: @js(['name' => old('name', $user->name), 'email' => old('email', $user->email), 'phone' => old('phone', $user->phone)]), errors: @js($fieldErrors('details')), showPassword: false }" novalidate
                          method="POST" action="{{ route('account.update') }}"
                          class="mt-8 grid gap-x-10 gap-y-8 border border-ink/10 p-6 sm:grid-cols-2 sm:p-10">
                        @csrf
                        @method('PUT')
                        <x-form-field name="name" label="Full name" autocomplete="name" id-prefix="profile-" class="sm:col-span-2" />
                        <x-form-field name="email" label="Email address" type="email" autocomplete="email" id-prefix="profile-" />
                        <x-form-field name="phone" label="Phone" type="tel" autocomplete="tel" id-prefix="profile-" />
                        <div class="sm:col-span-2"><x-button type="submit" variant="dark" icon="check">Save changes</x-button></div>
                    </form>

                    <h3 class="display mt-16 text-3xl">Change password</h3>
                    <div x-data="authForm('reset', { errors: @js($fieldErrors('password')) })" class="mt-8 border border-ink/10 p-6 sm:p-10">
                        <form method="POST" action="{{ route('account.password') }}" novalidate class="grid gap-x-10 gap-y-8 sm:grid-cols-2">
                            @csrf
                            @method('PUT')
                            <div class="sm:col-span-2 sm:max-w-sm">
                                <label class="field" for="current-password">
                                    <input id="current-password" name="current_password" type="password" :type="showPassword ? 'text' : 'password'" placeholder=" " autocomplete="current-password" class="field-input peer" :aria-invalid="!!errors.current_password">
                                    <span class="field-label">Current password</span>
                                </label>
                                <p class="field-error" x-show="errors.current_password" x-text="errors.current_password" x-cloak></p>
                            </div>
                            <div>
                                <x-form-field name="password" label="New password" type="password" autocomplete="new-password" id-prefix="change-" />
                                <x-password-strength />
                            </div>
                            <x-form-field name="password_confirmation" label="Confirm new password" type="password" autocomplete="new-password" id-prefix="change-" />
                            <div class="sm:col-span-2">
                                <button type="submit" class="btn btn-dark">
                                    <span>Update password</span>
                                    <span class="btn-icon"><x-icon name="key-round" /></span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
