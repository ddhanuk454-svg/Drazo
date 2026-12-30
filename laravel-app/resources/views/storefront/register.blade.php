@extends('storefront.layout')
@section('title', 'Create account | DRAZOE')
@section('content')
<section class="account-page market-shell">
    <div class="account-heading"><span class="section-kicker">JOIN DRAZOE</span><h1>Create an account</h1></div>
    @if($errors->any())<div class="account-message account-message-error">{{ $errors->first() }}</div>@endif
    <section class="account-card account-single-card">
        <form class="account-form" method="post" action="{{ route('register.submit') }}">@csrf
            <label for="full_name">Full name</label><input id="full_name" name="full_name" value="{{ old('full_name') }}" required>
            <label for="email">Email address</label><input id="email" name="email" type="email" value="{{ old('email') }}" required>
            <label for="password">Password</label><input id="password" name="password" type="password" minlength="8" required>
            <label for="password_confirmation">Confirm password</label><input id="password_confirmation" name="password_confirmation" type="password" minlength="8" required>
            <button class="account-primary-button" type="submit">Create account</button>
        </form>
        <p class="account-switch-link">Already have an account? <a href="{{ route('login') }}">Sign in</a></p>
        <p class="account-switch-link">Selling with DRAZOE? <a href="{{ route('seller.apply') }}">Apply for a seller account</a></p>
    </section>
</section>
@endsection
