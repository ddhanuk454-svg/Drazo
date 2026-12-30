@extends('storefront.layout')
@section('title', 'Your cart | DRAZOE')
@section('content')
<section class="cart-page market-shell">
    <div class="cart-heading"><h1>Your cart <span>{{ $items->count() }}</span></h1></div>
    @if(session('success'))<div class="account-message account-message-success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="account-message account-message-error" role="alert">{{ $errors->first() }}</div>@endif
    @if($items->isNotEmpty())
        <div class="cart-layout">
            <div class="cart-items">
                @foreach($items as $item)
                    <article class="cart-item">
                        <div class="cart-item-image">@if($item->primary_image)<img src="{{ $item->primary_image }}" alt="{{ $item->name }}">@endif</div>
                        <div class="cart-item-info">
                            <h2>{{ $item->name }}</h2><span class="cart-item-price">₹{{ number_format((float) $item->price, 2) }}</span>
                            <div class="cart-item-actions">
                                <form class="cart-quantity-form" method="post" action="{{ route('cart.update') }}">@csrf
                                    <input type="hidden" name="action" value="update"><input type="hidden" name="product_id" value="{{ $item->product_id }}">
                                    <label class="sr-only" for="quantity-{{ $item->product_id }}">Quantity for {{ $item->name }}</label>
                                    <input id="quantity-{{ $item->product_id }}" name="quantity" type="number" min="1" max="{{ $item->stock_quantity }}" value="{{ $item->quantity }}">
                                    <button type="submit">Update</button>
                                </form>
                                <form method="post" action="{{ route('cart.update') }}">@csrf
                                    <input type="hidden" name="action" value="remove"><input type="hidden" name="product_id" value="{{ $item->product_id }}">
                                    <button class="cart-remove-button" type="submit">Remove</button>
                                </form>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
            <aside class="cart-summary">
                <h2>Order summary</h2>
                <div><span>Subtotal</span><strong>₹{{ number_format($subtotal, 2) }}</strong></div>
                <div><span>Delivery</span><span>Free</span></div>
                <p>Free delivery and cash on delivery are available for this order.</p>
                <a class="account-primary-button cart-checkout-button" href="{{ route('checkout') }}">Proceed to checkout <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
            </aside>
        </div>
    @else
        <div class="cart-empty"><h2>Your cart is empty</h2><a href="{{ route('shop') }}">Continue shopping</a></div>
    @endif
</section>
@endsection
