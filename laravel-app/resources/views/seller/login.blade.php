<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#fff">
    <title>Seller sign in | DRAZOE</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('seller-dashboard.css') }}?v={{ filemtime(public_path('seller-dashboard.css')) }}">
</head>
<body class="seller-app">
    <main class="seller-auth-page">
        <a class="seller-brand seller-auth-brand" href="{{ route('home') }}"><span class="seller-brand-mark">D</span><span>DRAZOE<small>SELLER STUDIO</small></span></a>
        <section class="seller-auth-card">
            <span class="seller-auth-icon"><i class="fa-solid fa-store"></i></span>
            <span class="seller-eyebrow">WELCOME BACK</span>
            <h1>Seller Studio sign in</h1>
            <p>Sign in with the seller account linked to your DRAZOE store.</p>
            @if(session('success'))<div class="seller-alert seller-alert-success" role="status">{{ session('success') }}</div>@endif
            @if($errors->any())<div class="seller-alert seller-alert-error" role="alert">{{ $errors->first() }}</div>@endif
            <form class="seller-auth-form" method="post" action="{{ route('seller.login.submit') }}">
                @csrf
                <label for="seller-login-email">Seller email</label>
                <input id="seller-login-email" name="email" type="email" autocomplete="username" value="{{ old('email') }}" required>
                <label for="seller-login-password">Password</label>
                <input id="seller-login-password" name="password" type="password" autocomplete="current-password" required>
                <button class="seller-button" type="submit">Sign in to Seller Studio <i class="fa-solid fa-arrow-right"></i></button>
            </form>
            <p class="seller-auth-link">Not a seller yet? <a href="{{ route('seller.apply') }}">Apply to open a store</a></p>
            <a class="seller-auth-customer-link" href="{{ route('login') }}"><i class="fa-solid fa-arrow-left"></i> Customer account sign in</a>
        </section>
        <a class="seller-auth-home" href="{{ route('home') }}">© {{ date('Y') }} DRAZOE · Back to storefront</a>
    </main>
</body>
</html>
