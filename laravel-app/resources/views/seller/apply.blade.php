@extends('storefront.layout')
@section('title', 'Open a seller store | DRAZOE')
@section('content')
<section class="account-page market-shell">
    <div class="account-heading"><span class="section-kicker">GROW WITH DRAZOE</span><h1>Open your seller store</h1><p>Apply to list your products with DRAZOE.</p></div>
    @if($errors->any())<div class="account-message account-message-error" role="alert">{{ $errors->first() }}</div>@endif
    <section class="account-card account-single-card">
        <form class="account-form seller-apply" method="post" action="{{ route('seller.apply.submit') }}">@csrf
            <label for="seller-full-name">Your full name</label><input id="seller-full-name" name="full_name" value="{{ old('full_name') }}" maxlength="120" required>
            <label for="seller-email">Email address</label><input id="seller-email" name="email" type="email" value="{{ old('email') }}" maxlength="190" required>
            <label for="seller-phone">Phone number <span>Optional</span></label><input id="seller-phone" name="phone" type="tel" value="{{ old('phone') }}" maxlength="30">
            <label for="shop-name">Store name</label><input id="shop-name" name="shop_name" value="{{ old('shop_name') }}" maxlength="150" required>
            <label for="shop-description">About your store <span>Optional</span></label><textarea id="shop-description" name="description" rows="4" maxlength="5000">{{ old('description') }}</textarea>
            <label for="seller-password">Password</label><input id="seller-password" name="password" type="password" minlength="8" required>
            <label for="seller-password-confirmation">Confirm password</label><input id="seller-password-confirmation" name="password_confirmation" type="password" minlength="8" required>
            <button class="account-primary-button" type="submit">Create seller account <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></button>
        </form>
        <p class="account-switch-link">Already have a seller account? <a href="{{ route('seller.login') }}">Sign in to Seller Studio</a></p>
        <p class="account-switch-link">New seller accounts are reviewed before products can go live.</p>
    </section>
</section>
@endsection
