@extends('storefront.layout')
@section('title', 'Checkout | ' . ($siteSettings['site_name'] ?? 'DRAZOE'))
@section('content')
<section class="checkout-page market-shell">
    <div class="checkout-heading">
        <span class="section-kicker">SECURE CHECKOUT</span>
        <h1>Complete your order</h1>
        <p>Pay in cash when your order is delivered.</p>
    </div>
    @if($errors->any())<div class="account-message account-message-error" role="alert">{{ $errors->first() }}</div>@endif
    @if(session('coupon_success'))<div class="account-message account-message-success" role="status">{{ session('coupon_success') }}</div>@endif
    <section class="checkout-coupon-card">
        <div><strong><i class="fa-solid fa-ticket" aria-hidden="true"></i> Coupon code</strong><small>Apply a valid offer before placing your order.</small></div>
        @if($coupon)
            <span class="checkout-applied-coupon">{{ $coupon->code }} applied</span>
            <form method="post" action="{{ route('checkout.coupon.remove') }}">@csrf @method('DELETE')<button class="checkout-coupon-remove" type="submit">Remove</button></form>
        @else
            <form class="checkout-coupon-form" method="post" action="{{ route('checkout.coupon.apply') }}">@csrf
                <label class="sr-only" for="coupon-code">Coupon code</label>
                <input id="coupon-code" name="code" value="{{ old('code') }}" placeholder="Enter code" maxlength="40" required>
                <button class="checkout-coupon-apply" type="submit">Apply</button>
            </form>
        @endif
    </section>
    @if(!$itemsAvailable)
        <div class="account-message account-message-error" role="alert">Some items are unavailable or have insufficient stock. Please review your cart.</div>
    @endif
    <form class="checkout-form" method="post" action="{{ route('checkout.place') }}">
        @csrf
        <div class="checkout-main">
            <section class="checkout-card">
                <div class="checkout-card-heading">
                    <span class="checkout-step">1</span>
                    <div><h2>Delivery address</h2><p>Where should we deliver your order?</p></div>
                </div>
                <div class="checkout-address-fields">
                    <div class="checkout-field">
                        <label for="delivery-name">Recipient name</label>
                        <input id="delivery-name" name="recipient_name" type="text" maxlength="120" autocomplete="name" required value="{{ old('recipient_name', $user->full_name ?? '') }}">
                    </div>
                    <div class="checkout-field">
                        <label for="delivery-phone">Mobile number</label>
                        <input id="delivery-phone" name="phone" type="tel" maxlength="30" autocomplete="tel" required value="{{ old('phone', $user->phone ?? '') }}">
                    </div>
                    <div class="checkout-field checkout-field-wide">
                        <label for="delivery-address1">Address line 1</label>
                        <input id="delivery-address1" name="address_line1" type="text" maxlength="190" autocomplete="address-line1" required value="{{ old('address_line1') }}">
                    </div>
                    <div class="checkout-field checkout-field-wide">
                        <label for="delivery-address2">Address line 2 <span>Optional</span></label>
                        <input id="delivery-address2" name="address_line2" type="text" maxlength="190" autocomplete="address-line2" value="{{ old('address_line2') }}">
                    </div>
                    <div class="checkout-field">
                        <label for="delivery-city">City</label>
                        <input id="delivery-city" name="city" type="text" maxlength="100" autocomplete="address-level2" required value="{{ old('city') }}">
                    </div>
                    <div class="checkout-field">
                        <label for="delivery-state">State</label>
                        <input id="delivery-state" name="state_region" type="text" maxlength="100" autocomplete="address-level1" required value="{{ old('state_region') }}">
                    </div>
                    <div class="checkout-field">
                        <label for="delivery-pin">PIN code</label>
                        <input id="delivery-pin" name="postal_code" type="text" inputmode="numeric" maxlength="6" pattern="[1-9][0-9]{5}" autocomplete="postal-code" required value="{{ old('postal_code') }}">
                    </div>
                    <div class="checkout-field">
                        <label for="delivery-country">Country</label>
                        <input id="delivery-country" type="text" value="India" readonly>
                    </div>
                    <div class="checkout-field checkout-field-wide">
                        <label for="delivery-note">Delivery instructions <span>Optional</span></label>
                        <textarea id="delivery-note" name="customer_note" maxlength="1000" rows="3">{{ old('customer_note') }}</textarea>
                    </div>
                </div>
            </section>
            <section class="checkout-card checkout-payment-card">
                <div class="checkout-card-heading">
                    <span class="checkout-step">2</span>
                    <div><h2>Payment method</h2><p>Pay when your order arrives.</p></div>
                </div>
                <div class="checkout-cod-option">
                    <i class="fa-solid fa-money-bill-wave" aria-hidden="true"></i>
                    <span><strong>Cash on delivery</strong><small>Pay in cash when your package is delivered.</small></span>
                    <i class="fa-solid fa-circle-check checkout-cod-check" aria-hidden="true"></i>
                </div>
            </section>
        </div>
        <aside class="checkout-summary cart-summary">
            <h2>Order summary</h2>
            <div class="checkout-summary-items">
                @foreach($items as $item)
                    <div class="checkout-summary-item">
                        <span>{{ $item->name }} <small>× {{ $item->quantity }}</small></span>
                        <strong>₹{{ number_format((float) $item->price * (int) $item->quantity, 2) }}</strong>
                    </div>
                @endforeach
            </div>
            <div><span>Subtotal</span><strong>₹{{ number_format($subtotal, 2) }}</strong></div>
            <div><span>Delivery</span><strong>Free</strong></div>
            @if($discount > 0)<div class="checkout-discount-row"><span>Coupon discount</span><strong>−₹{{ number_format($discount, 2) }}</strong></div>@endif
            <div class="checkout-grand-total"><span>Total</span><strong>₹{{ number_format($grandTotal, 2) }}</strong></div>
            <p>Pay the total in cash when your order is delivered.</p>
            <button class="account-primary-button checkout-place-order" type="submit"{{ !$itemsAvailable ? ' disabled' : '' }}>Place COD order <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></button>
            <a class="checkout-back-link" href="{{ route('cart') }}">Back to cart</a>
        </aside>
    </form>
</section>
@endsection
