@php
    $wa = 'https://wa.me/'.preg_replace('/\D/', '', $settings['whatsapp']);
    // @section values arrive HTML-escaped; decode so {{ }} below escapes them exactly once.
    $metaTitle = html_entity_decode(trim($__env->yieldContent('title')), ENT_QUOTES) ?: $settings['store_name'].' | '.$settings['tagline'];
    $metaDesc = html_entity_decode(trim($__env->yieldContent('description')), ENT_QUOTES) ?: $settings['store_name'].' — laptop shop in Techno City Mall, Saddar, Karachi. New & used laptops, MacBooks, RAM, SSDs, batteries and chargers with warranty. Cash on delivery all over Pakistan.';
@endphp
<!doctype html>
<html lang="en" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#F4F6F8">
    <meta name="color-scheme" content="light dark">
    {{-- Apply the saved light/dark choice before the page paints (no flash). --}}
    <script>try{if(localStorage.getItem('zass-theme')==='dark')document.documentElement.dataset.theme='dark'}catch(e){}</script>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $metaTitle }}</title>
    <meta name="description" content="{{ $metaDesc }}">
    <meta name="robots" content="@yield('robots', 'index, follow, max-image-preview:large')">
    <link rel="canonical" href="{{ url()->current() }}">
    @if (! empty($settings['google_verification']))<meta name="google-site-verification" content="{{ $settings['google_verification'] }}">@endif
    @if (! empty($settings['bing_verification']))<meta name="msvalidate.01" content="{{ $settings['bing_verification'] }}">@endif
    <meta name="geo.region" content="PK-SD">
    <meta name="geo.placename" content="Karachi">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:locale" content="en_PK">
    <meta property="og:site_name" content="{{ $settings['store_name'] }}">
    <meta property="og:title" content="{{ $metaTitle }}">
    <meta property="og:description" content="{{ $metaDesc }}">
    <meta property="og:url" content="{{ url()->current() }}">
    @hasSection('og_image')<meta property="og:image" content="@yield('og_image')">@endif
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $metaTitle }}">
    <meta name="twitter:description" content="{{ $metaDesc }}">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="apple-touch-icon" href="{{ asset('img/logo-icon.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Oswald:wght@500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    {{-- Instant navigation: Chrome/Edge prerender pages when a link is hovered or touched. --}}
    <script type="speculationrules">
    {"prerender":[{"where":{"and":[{"href_matches":"/*"},{"not":{"href_matches":["/admin*","/cart*","/checkout*","/order/*","/track*"]}},{"not":{"selector_matches":"[data-no-prefetch]"}}]},"eagerness":"moderate"}]}
    </script>
    @stack('head')
</head>
<body class="@yield('body_class')">
    @include('store.partials.sprite')
    <a class="skip" href="#main">Skip to content</a>

    @if ($settings['announcement'])
    <div class="announce">
        <div class="container announce__inner">
            <span class="announce__item"><svg class="ic"><use href="#i-truck"/></svg> {{ $settings['announcement'] }}</span>
            <span class="announce__item hide-sm"><svg class="ic"><use href="#i-clock"/></svg> {{ $settings['hours'] }}</span>
            <a class="announce__item announce__wa" href="{{ $wa }}" target="_blank" rel="noopener"><svg class="ic"><use href="#i-chat"/></svg> WhatsApp us</a>
        </div>
    </div>
    @endif

    <header class="header" id="header">
        <div class="container header__inner">
            <a href="{{ route('home') }}" class="logo" aria-label="{{ $settings['store_name'] }} home">
                <img class="logo__img logo__img--on-light" src="{{ asset('img/logo.svg') }}" alt="{{ $settings['store_name'] }}" width="149" height="40">
                <img class="logo__img logo__img--on-dark" src="{{ asset('img/logo-light.svg') }}" alt="" width="149" height="40" aria-hidden="true">
            </a>

            <nav class="nav" aria-label="Main">
                <button type="button" class="nav__shop" aria-expanded="false" aria-controls="megaMenu" data-mega-toggle>Shop <svg class="ic"><use href="#i-right"/></svg></button>
                <a href="{{ route('shop', ['sort' => 'newest']) }}">New in</a>
                <a href="{{ route('deals') }}">Deals</a>
                <a href="{{ route('shop') }}">All products</a>
                <a href="{{ route('visit') }}" @if(request()->routeIs('visit')) aria-current="page" @endif>Visit store</a>
            </nav>

            <form class="search" role="search" action="{{ route('shop') }}" method="get" data-suggest="{{ route('suggest') }}">
                <svg class="ic"><use href="#i-search"/></svg>
                <label class="sr-only" for="searchInput">Search products</label>
                <input type="search" id="searchInput" name="q" value="{{ request('q') }}" placeholder="Search laptops, RAM, SSDs, chargers…" autocomplete="off" enterkeyhint="search">
                <kbd class="hide-sm">/</kbd>
                <div class="suggest" id="suggest" role="listbox"></div>
            </form>

            <div class="header__actions">
                <button type="button" class="icon-btn" data-theme-toggle aria-label="Switch to dark mode" title="Dark / light mode"><svg class="ic i-moon"><use href="#i-moon"/></svg><svg class="ic i-sun"><use href="#i-sun"/></svg></button>
                <a class="icon-btn" href="{{ route('wishlist') }}" data-wish-link aria-label="Saved items" title="Saved items"><svg class="ic"><use href="#i-heart"/></svg><span class="badge" data-wish-count data-zero>0</span></a>
                <a class="icon-btn hide-sm" href="{{ route('cart') }}" aria-label="Cart" title="Cart"><svg class="ic"><use href="#i-cart"/></svg><span class="badge" data-cart-count @if(!$cartCount) data-zero @endif>{{ $cartCount }}</span></a>

                <div class="account" data-account>
                    <button type="button" class="account__btn" aria-expanded="false" aria-controls="accountMenu" aria-label="Account and help" data-account-toggle>
                        <svg class="ic"><use href="#i-user"/></svg><span class="account__label">Account</span><svg class="ic account__chev"><use href="#i-right"/></svg>
                    </button>
                    <div class="account__menu" id="accountMenu" hidden>
                        <div class="account__head">
                            <strong>Welcome to Zass</strong>
                            <span>Track orders and get quick help</span>
                        </div>
                        <a class="btn btn--primary account__cta" href="{{ route('track') }}"><svg class="ic"><use href="#i-box"/></svg> Track your order</a>
                        <a class="account__item" href="{{ route('wishlist') }}" data-wish-link><svg class="ic"><use href="#i-heart"/></svg> Saved items <span class="account__count" data-wish-count-text></span></a>
                        <a class="account__item" href="{{ $wa }}" target="_blank" rel="noopener"><svg class="ic"><use href="#i-chat"/></svg> Chat on WhatsApp</a>
                        <a class="account__item" href="tel:{{ preg_replace('/[^\d+]/', '', $settings['phone']) }}"><svg class="ic"><use href="#i-phone"/></svg> Call the store</a>
                        <a class="account__item" href="{{ route('visit') }}"><svg class="ic"><use href="#i-pin"/></svg> Visit the store</a>
                    </div>
                </div>
            </div>
        </div>
    </header>
    @include('store.partials.mega-menu')

    <main id="main">
        @yield('content')
    </main>

    <footer class="footer" id="contact">
        <div class="container footer__grid">
            <div class="footer__brand">
                <a href="{{ route('home') }}" class="logo">
                    <img class="logo__img" src="{{ asset('img/logo-light.svg') }}" alt="{{ $settings['store_name'] }}" width="164" height="44" loading="lazy">
                </a>
                <p>Laptops and laptop parts with official warranty. A real store you can walk into.</p>
                <div class="hero__cta" style="max-width:420px">
                    <a href="{{ $wa }}" class="btn btn--wa btn--sm" target="_blank" rel="noopener"><svg class="ic"><use href="#i-chat"/></svg> WhatsApp</a>
                    <a href="tel:{{ preg_replace('/[^\d+]/', '', $settings['phone']) }}" class="btn btn--ghost btn--sm"><svg class="ic"><use href="#i-phone"/></svg> Call</a>
                </div>
            </div>
            <div class="footer__col">
                <h3>Shop</h3>
                @foreach ($navCategories->take(5) as $c)
                    <a href="{{ route('category', $c) }}">{{ $c->name }}</a>
                @endforeach
                <a href="{{ route('deals') }}">Deals</a>
            </div>
            <div class="footer__col">
                <h3>Help</h3>
                <a href="{{ route('track') }}">Track order</a>
                @foreach ($footerPages as $p)
                    <a href="{{ route('page', $p) }}">{{ $p->title }}</a>
                @endforeach
            </div>
            <div class="footer__col">
                <h3>Visit us</h3>
                <p><svg class="ic"><use href="#i-pin"/></svg> {{ $settings['address'] }}</p>
                <p><svg class="ic"><use href="#i-clock"/></svg> {{ $settings['hours'] }}</p>
                <p><svg class="ic"><use href="#i-phone"/></svg> <a href="tel:{{ preg_replace('/[^\d+]/', '', $settings['phone']) }}">{{ $settings['phone'] }}</a></p>
                @if ($settings['email'])<p><svg class="ic"><use href="#i-chat"/></svg> <a href="mailto:{{ $settings['email'] }}">{{ $settings['email'] }}</a></p>@endif
            </div>
        </div>
        <div class="container footer__bottom">
            <span>© {{ date('Y') }} {{ $settings['store_name'] }}</span>
            <span>
                @foreach (['facebook' => 'Facebook', 'instagram' => 'Instagram', 'tiktok' => 'TikTok', 'youtube' => 'YouTube'] as $k => $label)
                    @if ($settings[$k])<a href="{{ $settings[$k] }}" target="_blank" rel="noopener" style="margin-left:12px">{{ $label }}</a>@endif
                @endforeach
                <span style="margin-left:12px">Cash on delivery · Bank transfer</span>
            </span>
        </div>
    </footer>

    <nav class="bottom-nav" aria-label="Mobile">
        <a href="{{ route('home') }}" @class(['active' => request()->routeIs('home')])><svg class="ic"><use href="#i-home"/></svg><span>Home</span></a>
        <button type="button" @class(['active' => request()->routeIs('shop', 'category', 'brand', 'deals', 'product')]) aria-expanded="false" aria-controls="megaMenu" data-mega-toggle><svg class="ic"><use href="#i-grid"/></svg><span>Shop</span></button>
        <button type="button" id="mSearch"><svg class="ic"><use href="#i-search"/></svg><span>Search</span></button>
        <a href="{{ route('cart') }}" @class(['active' => request()->routeIs('cart', 'checkout')])><svg class="ic"><use href="#i-cart"/></svg><span>Cart</span><span class="badge" data-cart-count @if(!$cartCount) data-zero @endif>{{ $cartCount }}</span></a>
        <a href="{{ route('track') }}" @class(['active' => request()->routeIs('track')])><svg class="ic"><use href="#i-box"/></svg><span>Orders</span></a>
    </nav>

    @unless (request()->routeIs('checkout', 'cart'))
    <a class="fab" href="{{ $wa }}" target="_blank" rel="noopener" aria-label="Chat with us on WhatsApp"><svg class="ic"><use href="#i-chat"/></svg></a>
    @endunless

    <div class="toast" id="toast" role="status" aria-live="polite">{{ session('toast') }}</div>
    @stack('scripts')
</body>
</html>
