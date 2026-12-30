<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#fff">
    <title>@yield('title', 'Admin dashboard | DRAZOE')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('admin-dashboard.css') }}?v={{ filemtime(public_path('admin-dashboard.css')) }}">
</head>
<body class="admin-app">
    <div class="admin-frame">
        <aside class="admin-sidebar">
            <a class="admin-brand" href="{{ route('admin.dashboard') }}"><span class="admin-brand-mark">D</span><span>DRAZOE<small>ADMIN STUDIO</small></span></a>
            <nav class="admin-sidebar-nav" aria-label="Admin workspace">
                <span class="admin-sidebar-label">OVERVIEW</span>
                <a class="admin-sidebar-link{{ request()->routeIs('admin.dashboard') ? ' active' : '' }}" href="{{ route('admin.dashboard') }}"><i class="fa-solid fa-house" aria-hidden="true"></i> Dashboard</a>
                <span class="admin-sidebar-label">STORE MANAGEMENT</span>
                @if(in_array('*', $adminPermissions ?? [], true) || in_array('users.manage', $adminPermissions ?? [], true))<a class="admin-sidebar-link{{ request()->routeIs('admin.users*') ? ' active' : '' }}" href="{{ url('/admin/users') }}"><i class="fa-solid fa-users" aria-hidden="true"></i> Users</a>@endif
                @if(in_array('*', $adminPermissions ?? [], true) || in_array('sellers.manage', $adminPermissions ?? [], true))<a class="admin-sidebar-link{{ request()->routeIs('admin.sellers*') ? ' active' : '' }}" href="{{ url('/admin/sellers') }}"><i class="fa-solid fa-store" aria-hidden="true"></i> Sellers</a>@endif
                @if(in_array('*', $adminPermissions ?? [], true) || in_array('catalog.manage', $adminPermissions ?? [], true))
                    <a class="admin-sidebar-link{{ request()->routeIs('admin.products*') ? ' active' : '' }}" href="{{ url('/admin/products') }}"><i class="fa-solid fa-box-open" aria-hidden="true"></i> Products</a>
                    <a class="admin-sidebar-link{{ request()->routeIs('admin.categories*') ? ' active' : '' }}" href="{{ url('/admin/categories') }}"><i class="fa-solid fa-layer-group" aria-hidden="true"></i> Categories</a>
                    <a class="admin-sidebar-link{{ request()->routeIs('admin.reviews*') ? ' active' : '' }}" href="{{ url('/admin/reviews') }}"><i class="fa-solid fa-star" aria-hidden="true"></i> Reviews</a>
                @endif
                @if(in_array('*', $adminPermissions ?? [], true) || in_array('orders.manage', $adminPermissions ?? [], true))
                    <a class="admin-sidebar-link{{ request()->routeIs('admin.orders*') ? ' active' : '' }}" href="{{ url('/admin/orders') }}"><i class="fa-solid fa-clipboard-list" aria-hidden="true"></i> Orders</a>
                    <a class="admin-sidebar-link{{ request()->routeIs('admin.returns*') ? ' active' : '' }}" href="{{ url('/admin/returns') }}"><i class="fa-solid fa-rotate-left" aria-hidden="true"></i> Returns & refunds</a>
                @endif
                @if(in_array('*', $adminPermissions ?? [], true) || in_array('payments.view', $adminPermissions ?? [], true))<a class="admin-sidebar-link{{ request()->routeIs('admin.payments*') ? ' active' : '' }}" href="{{ url('/admin/payments') }}"><i class="fa-solid fa-credit-card" aria-hidden="true"></i> Payments</a>@endif
                <span class="admin-sidebar-label">GROWTH & CONTENT</span>
                @if(in_array('*', $adminPermissions ?? [], true) || in_array('marketing.manage', $adminPermissions ?? [], true))
                    <a class="admin-sidebar-link{{ request()->is('admin/coupons*') ? ' active' : '' }}" href="{{ url('/admin/coupons') }}"><i class="fa-solid fa-ticket" aria-hidden="true"></i> Coupons</a>
                    <a class="admin-sidebar-link{{ request()->is('admin/campaigns*') ? ' active' : '' }}" href="{{ url('/admin/campaigns') }}"><i class="fa-solid fa-bolt" aria-hidden="true"></i> Campaigns</a>
                    <a class="admin-sidebar-link{{ request()->is('admin/banners*') ? ' active' : '' }}" href="{{ url('/admin/banners') }}"><i class="fa-regular fa-images" aria-hidden="true"></i> Banners</a>
                @endif
                @if(in_array('*', $adminPermissions ?? [], true) || in_array('site.manage', $adminPermissions ?? [], true))<a class="admin-sidebar-link{{ request()->routeIs('admin.settings*') ? ' active' : '' }}" href="{{ url('/admin/settings') }}"><i class="fa-solid fa-sliders" aria-hidden="true"></i> Website settings</a>@endif
                @if(in_array('*', $adminPermissions ?? [], true) || in_array('reports.view', $adminPermissions ?? [], true))<a class="admin-sidebar-link{{ request()->routeIs('admin.reports*') ? ' active' : '' }}" href="{{ url('/admin/reports') }}"><i class="fa-solid fa-chart-line" aria-hidden="true"></i> Reports</a>@endif
                <span class="admin-sidebar-label">CUSTOMER CARE</span>
                @if(in_array('*', $adminPermissions ?? [], true) || in_array('support.manage', $adminPermissions ?? [], true))
                    <a class="admin-sidebar-link{{ request()->routeIs('admin.complaints*') ? ' active' : '' }}" href="{{ url('/admin/complaints') }}"><i class="fa-solid fa-life-ring" aria-hidden="true"></i> Complaints</a>
                    <a class="admin-sidebar-link{{ request()->routeIs('admin.tickets*') ? ' active' : '' }}" href="{{ url('/admin/tickets') }}"><i class="fa-solid fa-envelope" aria-hidden="true"></i> Support tickets</a>
                @endif
                <span class="admin-sidebar-label">ADMINISTRATION</span>
                @if(in_array('*', $adminPermissions ?? [], true) || in_array('admins.manage', $adminPermissions ?? [], true))<a class="admin-sidebar-link{{ request()->routeIs('admin.roles*') ? ' active' : '' }}" href="{{ url('/admin/roles') }}"><i class="fa-solid fa-user-shield" aria-hidden="true"></i> Roles & permissions</a>@endif
                @if(in_array('*', $adminPermissions ?? [], true) || in_array('profile.manage', $adminPermissions ?? [], true))<a class="admin-sidebar-link{{ request()->routeIs('admin.profile*') ? ' active' : '' }}" href="{{ url('/admin/profile') }}"><i class="fa-regular fa-user" aria-hidden="true"></i> Admin profile</a>@endif
            </nav>
            <div class="admin-sidebar-note"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i><span>Admin access is protected and limited to active administrator accounts.</span></div>
            <a class="admin-back-store" href="{{ route('home') }}"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Back to storefront</a>
        </aside>
        <div class="admin-workspace">
            <header class="admin-topbar">
                <span class="admin-breadcrumb">Admin workspace <i class="fa-solid fa-chevron-right" aria-hidden="true"></i> @yield('section-title', 'Overview')</span>
                <div class="admin-top-actions">
                    <a class="admin-store-link" href="{{ route('home') }}"><i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i> View store</a>
                    <span class="admin-user-chip"><span>{{ strtoupper(substr((string) session('user_name', 'A'), 0, 1)) }}</span>{{ session('user_name', 'Admin') }}</span>
                    <form method="post" action="{{ route('admin.logout') }}">@csrf<button class="admin-logout" type="submit" aria-label="Sign out"><i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i></button></form>
                </div>
            </header>
            <main class="admin-main">@yield('content')</main>
        </div>
    </div>
</body>
</html>
