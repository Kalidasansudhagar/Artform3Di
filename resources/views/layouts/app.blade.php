<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="no-js">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    @php
        // Section values set with @section('x', '...') are already HTML-escaped by Blade.
        $title = trim($__env->yieldContent('title_full'))
            ?: (($t = trim($__env->yieldContent('title'))) ? $t.' – Artform 3Di' : 'Artform 3Di – 3D Printing &amp; Custom Manufacturing Chennai');
        $description = trim($__env->yieldContent('description'))
            ?: 'Artform 3Di offers 3D printing, CAD/CAM design, rapid prototyping, reverse engineering and custom manufacturing in Chennai, plus 3D printed products to buy online.';
        $canonical = trim($__env->yieldContent('canonical')) ?: url()->current();
        $ogImage = trim($__env->yieldContent('og_image')) ?: asset('assets/images/brand/logo-dark.png');
    @endphp
    <title>{!! $title !!}</title>
    <meta name="description" content="{!! $description !!}">
    <link rel="canonical" href="{{ $canonical }}">
    @hasSection('robots')<meta name="robots" content="@yield('robots')">@endif
    <meta name="theme-color" content="#0c0c0d">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="cart-count" content="{{ \App\Support\Cart::count() }}">
    <meta property="og:site_name" content="Artform 3Di">
    <meta property="og:title" content="{!! $title !!}">
    <meta property="og:description" content="{!! $description !!}">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:url" content="{{ $canonical }}">
    <meta property="og:image" content="{{ $ogImage }}">
    <meta name="twitter:card" content="summary_large_image">
    @if ($verification = config('artform.seo.gsc_verification'))
        <meta name="google-site-verification" content="{{ $verification }}">
    @endif
    @if (($ga = config('artform.seo.ga4_id')) && app()->isProduction())
        <script async src="https://www.googletagmanager.com/gtag/js?id={{ urlencode($ga) }}"></script>
        <script>window.dataLayer = window.dataLayer || []; function gtag(){dataLayer.push(arguments);} gtag('js', new Date()); gtag('config', @js($ga));</script>
    @endif
    <x-schema.local-business />
    @stack('schema')
    <link rel="icon" href="{{ asset('assets/icons/favicon.png') }}" type="image/png">
    <link rel="apple-touch-icon" href="{{ asset('assets/icons/favicon.png') }}">

    <script>
        document.documentElement.classList.replace('no-js', 'js');
        // ?motion=off disables animation (useful for QA and screenshots).
        if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches && !/[?&]motion=off/.test(location.search)) {
            document.documentElement.classList.add('motion');
        }
    </script>

    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body x-data x-effect="document.documentElement.classList.toggle('overflow-hidden', $store.ui.locked)" @keydown.escape.window="$store.ui.closeAll()" class="@yield('body_class', 'bg-paper') @auth has-tabbar pb-[calc(4rem+env(safe-area-inset-bottom))] lg:pb-0 @endauth">
    <a href="#main" class="skip-link">Skip to content</a>
    <div class="page-curtain" aria-hidden="true"></div>

    <x-header :theme="trim($__env->yieldContent('header_theme', 'dark'))" :solid="$__env->hasSection('header_solid')" />

    <main id="main">
        @yield('content')
    </main>

    <x-footer />

    <x-search-overlay />
    <x-quick-view />
    <x-account-drawer />
    <x-toast />
    <x-whatsapp-float />
    @auth
        <x-mobile-tabbar />
    @endauth
    @if (session('notice'))
        <div x-data x-init="$nextTick(() => $store.ui.notify(@js(session('notice'))))" hidden></div>
    @endif

    @stack('scripts')
</body>
</html>
