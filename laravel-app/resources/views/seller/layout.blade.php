<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#fff">
    <title>@yield('title', 'Seller dashboard | DRAZOE')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('seller-dashboard.css') }}?v={{ filemtime(public_path('seller-dashboard.css')) }}">
</head>
<body class="seller-app">
    <div class="seller-frame">
        <aside class="seller-sidebar" id="seller-sidebar">
            <a class="seller-brand" href="{{ route('seller.dashboard') }}"><span class="seller-brand-mark">D</span><span>DRAZOE<small>SELLER STUDIO</small></span></a>
            <div class="seller-store-card">
                <span class="seller-store-avatar">{{ strtoupper(substr($seller->shop_name, 0, 1)) }}</span>
                <span><strong>{{ $seller->shop_name }}</strong><small class="seller-status-text">{{ ucfirst($seller->status) }} seller</small></span>
            </div>
            <nav class="seller-nav" aria-label="Seller dashboard">
                <span class="seller-nav-label">WORKSPACE</span>
                <a class="{{ request()->routeIs('seller.dashboard') ? 'active' : '' }}" href="{{ route('seller.dashboard') }}"><i class="fa-solid fa-house"></i><span>Overview</span></a>
                <a class="{{ request()->routeIs('seller.products*') ? 'active' : '' }}" href="{{ route('seller.products') }}"><i class="fa-solid fa-box-open"></i><span>My products</span></a>
                @if($seller->status === 'approved')<a href="{{ route('seller.products.create') }}"><i class="fa-solid fa-circle-plus"></i><span>Add new product</span></a>@endif
                <a class="{{ request()->routeIs('seller.orders*') ? 'active' : '' }}" href="{{ route('seller.orders') }}"><i class="fa-solid fa-clipboard-list"></i><span>Manage orders</span></a>
                <a class="{{ request()->routeIs('seller.inventory*') ? 'active' : '' }}" href="{{ route('seller.inventory') }}"><i class="fa-solid fa-boxes-stacked"></i><span>Inventory</span></a>
                <a class="{{ request()->routeIs('seller.customers') ? 'active' : '' }}" href="{{ route('seller.customers') }}"><i class="fa-solid fa-users"></i><span>Customers</span></a>
                <span class="seller-nav-label">BUSINESS</span>
                <a class="{{ request()->routeIs('seller.earnings') ? 'active' : '' }}" href="{{ route('seller.earnings') }}"><i class="fa-solid fa-wallet"></i><span>Earnings & payments</span></a>
                <a class="{{ request()->routeIs('seller.commission') ? 'active' : '' }}" href="{{ route('seller.commission') }}"><i class="fa-solid fa-percent"></i><span>Commission</span></a>
                <a class="{{ request()->routeIs('seller.reviews') ? 'active' : '' }}" href="{{ route('seller.reviews') }}"><i class="fa-solid fa-star"></i><span>Reviews & ratings</span></a>
                <span class="seller-nav-label">MY STORE</span>
                <a class="{{ request()->routeIs('seller.settings') ? 'active' : '' }}" href="{{ route('seller.settings') }}"><i class="fa-solid fa-sliders"></i><span>Store settings</span></a>
                <a class="{{ request()->routeIs('seller.profile*') ? 'active' : '' }}" href="{{ route('seller.profile') }}"><i class="fa-regular fa-user"></i><span>Seller profile</span></a>
            </nav>
            <a class="seller-back-store" href="{{ route('home') }}"><i class="fa-solid fa-arrow-left"></i> Back to storefront</a>
        </aside>
        <div class="seller-workspace">
            <header class="seller-topbar">
                <button class="seller-menu-toggle" type="button" aria-label="Toggle dashboard menu" aria-expanded="false" aria-controls="seller-sidebar"><i class="fa-solid fa-bars"></i></button>
                <div class="seller-breadcrumb"><span>Seller workspace</span><i class="fa-solid fa-chevron-right"></i><strong>@yield('section-title', 'Overview')</strong></div>
                <div class="seller-top-actions">
                    <a class="seller-storefront-link" href="{{ route('home') }}" target="_blank" rel="noopener"><i class="fa-solid fa-arrow-up-right-from-square"></i><span>View store</span></a>
                    <span class="seller-user-chip"><span>{{ strtoupper(substr($seller->full_name, 0, 1)) }}</span>{{ $seller->full_name }}</span>
                    <form method="post" action="{{ route('seller.logout') }}">@csrf<button class="seller-logout" type="submit" aria-label="Sign out"><i class="fa-solid fa-arrow-right-from-bracket"></i></button></form>
                </div>
            </header>
            <main class="seller-main">
                @if(session('success'))<div class="seller-alert seller-alert-success" role="status"><i class="fa-solid fa-circle-check"></i>{{ session('success') }}</div>@endif
                @if($errors->any())<div class="seller-alert seller-alert-error" role="alert"><i class="fa-solid fa-circle-exclamation"></i>{{ $errors->first() }}</div>@endif
                @if($seller->status !== 'approved')
                    <div class="seller-review-banner"><i class="fa-solid fa-hourglass-half"></i><span><strong>Your seller application is {{ $seller->status }}.</strong> You can set up your store while our team reviews it. Product and order actions unlock after approval.</span></div>
                @endif
                @yield('content')
            </main>
        </div>
    </div>
    <div class="seller-sidebar-scrim" data-seller-close></div>
    <script>
        (function () {
            var button = document.querySelector('.seller-menu-toggle');
            var frame = document.querySelector('.seller-frame');
            var scrim = document.querySelector('[data-seller-close]');
            if (!button || !frame || !scrim) return;
            button.addEventListener('click', function () {
                var open = frame.classList.toggle('seller-sidebar-open');
                button.setAttribute('aria-expanded', String(open));
            });
            scrim.addEventListener('click', function () {
                frame.classList.remove('seller-sidebar-open');
                button.setAttribute('aria-expanded', 'false');
            });
        }());
    </script>
</body>
</html>
