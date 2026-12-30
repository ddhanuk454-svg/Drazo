<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', ($siteSettings['site_name'] ?? 'DRAZOE'))</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('storefront.css') }}?v={{ filemtime(public_path('storefront.css')) }}">
</head>
<body>
<div class="topline">
    <div class="market-shell topline-inner">
        <span>Welcome to {{ $siteSettings['site_name'] ?? 'DRAZOE' }} — your everyday shopping destination</span>
        <div><a href="{{ route('seller.apply') }}">Become a Supplier</a><span class="topline-divider"></span><a class="topline-admin-link" href="{{ route('admin.login') }}"><i class="fa-solid fa-lock" aria-hidden="true"></i> Admin</a></div>
    </div>
</div>
<header class="site-header">
    <div class="header-main market-shell">
        <button class="menu-toggle" type="button" aria-label="Open navigation" aria-expanded="false"><i class="fa-solid fa-bars"></i></button>
        <a class="wordmark" href="{{ route('home') }}"><span class="wordmark-mark">@if(!empty($siteSettings['logo_url']))<img src="{{ $siteSettings['logo_url'] }}" alt="">@else D @endif</span>{{ $siteSettings['site_name'] ?? 'DRAZOE' }}</a>
        <form class="header-search" action="{{ route('shop') }}" method="get" role="search">
            <label class="sr-only" for="site-search">Search products</label>
            <i class="fa-solid fa-magnifying-glass"></i>
            <input id="site-search" type="search" name="q" value="{{ request('q') }}" placeholder="Search products or categories" autocomplete="off" data-suggestions-url="{{ route('search.suggestions') }}">
            <div class="search-suggestions" id="search-suggestions" role="listbox" hidden></div>
            <button type="submit" aria-label="Search"><i class="fa-solid fa-arrow-right"></i></button>
        </form>
        <div class="header-actions">
            <a class="header-action" href="{{ session('user_id') ? route('profile') : route('login') }}"><i class="fa-regular fa-user"></i><span>Profile</span></a>
            <a class="header-action cart-header-action" href="{{ route('cart') }}"><i class="fa-solid fa-bag-shopping"></i><span>Cart</span></a>
        </div>
    </div>
    <nav class="main-nav" aria-label="Main navigation">
        <div class="market-shell nav-inner">
            <a class="nav-link{{ request()->routeIs('home') ? ' active' : '' }}" href="{{ route('home') }}"{{ request()->routeIs('home') ? ' aria-current=page' : '' }}>For You</a>
            @foreach($categories as $category)
                @php($isActiveCategory = request()->routeIs('shop') && request('category') === $category->slug)
                <a class="nav-link{{ $isActiveCategory ? ' active' : '' }}" href="{{ route('shop', ['category' => $category->slug]) }}"{{ $isActiveCategory ? ' aria-current=page' : '' }}>{{ $category->name }}</a>
            @endforeach
        </div>
    </nav>
</header>
<main>
@yield('content')
</main>
<footer class="site-footer">
    <div class="market-shell footer-grid">
        <div class="footer-brand">
            <a class="wordmark footer-wordmark" href="{{ route('home') }}">{{ $siteSettings['site_name'] ?? 'DRAZOE' }}<span>.</span></a>
            <p>{{ $siteSettings['footer_text'] ?? "Discover fashion, home, beauty and everyday favourites at prices you'll love." }}</p>
        </div>
        <div class="footer-column">
            <h2>Explore</h2>
            <a href="{{ route('home') }}#categories">Shop categories <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
            <a href="{{ route('home') }}#collection">Trending products <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
            <a href="{{ route('home') }}#our-story">Sell with us <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
            <a href="{{ route('shop') }}">All products <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
            <a href="{{ route('about') }}">About us <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
            <a href="{{ route('contact') }}">Contact us <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
            <a href="{{ route('privacy') }}">Privacy policy <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
            <a href="{{ route('terms') }}">Terms & conditions <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
        </div>
        <div class="footer-column" id="newsletter">
            <h2><i class="fa-regular fa-envelope" aria-hidden="true"></i> Stay in the know</h2>
            <p>@if(!empty($siteSettings['contact_email']))Email us: <a href="mailto:{{ $siteSettings['contact_email'] }}">{{ $siteSettings['contact_email'] }}</a>@else Get updates on new finds, fresh styles and special offers.@endif</p>
            <span class="footer-coming-soon"><i class="fa-solid fa-sparkles" aria-hidden="true"></i> More exciting finds, coming soon.</span>
        </div>
    </div>
    <div class="market-shell footer-bottom">
        <span>&copy; {{ date('Y') }} {{ $siteSettings['site_name'] ?? 'DRAZOE' }}. All rights reserved.</span>
        <span><i class="fa-solid fa-heart" aria-hidden="true"></i> {{ $siteSettings['footer_text'] ?? 'Good finds. Great prices. Delivered with care.' }}</span>
    </div>
    @if (request()->routeIs('home'))
        <div class="market-shell photo-attribution">
            Mall slideshow photos:
            <a href="https://commons.wikimedia.org/wiki/Category:Mall_of_India" target="_blank" rel="noopener noreferrer">DLF Mall of India</a>
            by <a href="https://commons.wikimedia.org/wiki/User:AjayDas" target="_blank" rel="noopener noreferrer">AjayDas</a>
            under <a href="https://creativecommons.org/licenses/by-sa/4.0/" target="_blank" rel="noopener noreferrer">CC BY-SA 4.0</a>.
        </div>
    @endif
</footer>
<script src="{{ asset('main.js') }}?v={{ filemtime(public_path('main.js')) }}"></script>
</body>
</html>
