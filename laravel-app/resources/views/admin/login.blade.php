<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#fff">
    <title>Admin sign in | DRAZOE</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('storefront.css') }}?v={{ filemtime(public_path('storefront.css')) }}">
    <link rel="stylesheet" href="{{ asset('admin-dashboard.css') }}?v={{ filemtime(public_path('admin-dashboard.css')) }}">
</head>
<body class="admin-login-page">
    <main class="admin-login-shell">
        <a class="admin-login-brand" href="{{ route('home') }}"><span class="wordmark-mark">D</span>DRAZOE</a>
        <section class="admin-login-card">
            <div class="admin-login-icon"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i></div>
            <span class="admin-eyebrow">SECURE WORKSPACE</span>
            <h1>Admin sign in</h1>
            <p>Sign in with an active administrator account to continue.</p>
            @if(session('success'))<div class="account-message account-message-success" role="status">{{ session('success') }}</div>@endif
            @if($errors->any())<div class="account-message account-message-error" role="alert">{{ $errors->first() }}</div>@endif
            <form class="account-form" method="post" action="{{ route('admin.login.submit') }}">
                @csrf
                <label for="email">Email address</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required>
                <label for="password">Password</label>
                <input id="password" name="password" type="password" autocomplete="current-password" required>
                <button class="account-primary-button" type="submit"><i class="fa-solid fa-lock" aria-hidden="true"></i> Sign in securely</button>
            </form>
            <a class="admin-back-link" href="{{ route('home') }}"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Back to DRAZOE</a>
        </section>
    </main>
</body>
</html>
