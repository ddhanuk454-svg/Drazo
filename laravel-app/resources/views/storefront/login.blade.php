@extends('storefront.layout')
@section('title', 'Sign in | DRAZOE')
@section('content')
<section class="account-page market-shell">
    <div class="account-heading"><span class="section-kicker">YOUR DRAZOE</span><h1>Welcome back</h1></div>
    @if(session('success'))<div class="account-message account-message-success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="account-message account-message-error">{{ $errors->first() }}</div>@endif
    <section class="account-card account-single-card">
        <form class="account-form" method="post" action="{{ route('login.submit') }}">@csrf
            <label for="email">Email address</label><input id="email" name="email" type="email" value="{{ old('email') }}" required>
            <label for="password">Password</label><input id="password" name="password" type="password" required>
            <button class="account-primary-button" type="submit">Sign in</button>
        </form>
        <div class="account-divider"><span>or continue with</span></div>
        <div class="social-auth-buttons" aria-label="Sign in with a social account">
            <a class="social-login-button social-login-google" href="{{ route('social.redirect', 'google') }}"><i class="fa-brands fa-google" aria-hidden="true"></i><span>Continue with Google</span></a>
            <a class="social-login-button social-login-facebook" href="{{ route('social.redirect', 'facebook') }}"><i class="fa-brands fa-facebook-f" aria-hidden="true"></i><span>Continue with Facebook</span></a>
        </div>
        <p class="account-switch-link">New to DRAZOE? <a href="{{ route('register') }}">Create an account</a></p>
        <p class="account-switch-link">Seller account? <a href="{{ route('seller.login') }}">Sign in to Seller Studio</a></p>
    </section>
</section>
@endsection
