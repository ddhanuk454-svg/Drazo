@extends('storefront.layout')
@section('title', $product->name . ' | DRAZOE')
@section('content')
<section class="product-detail-page market-shell">
    <nav class="shop-breadcrumb product-breadcrumb" aria-label="Breadcrumb">
        <a href="{{ route('home') }}">Home</a>
        <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
        <a href="{{ route('shop', ['category' => $product->category_slug]) }}">{{ $product->category_name }}</a>
        <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
        <span>{{ $product->name }}</span>
    </nav>
    <div class="product-detail-layout">
        <div class="product-detail-photo">
            @if($product->primary_image)
                <img src="{{ $product->primary_image }}" alt="{{ $product->name }}">
            @else
                <span class="product-image-fallback"><i class="fa-regular fa-image" aria-hidden="true"></i><span>Image coming soon</span></span>
            @endif
        </div>
        <section class="product-detail-info" aria-labelledby="product-title">
            <span class="section-kicker">{{ $product->category_name }}</span>
            <h1 id="product-title">{{ $product->name }}</h1>
            <p class="product-detail-seller">Sold by <strong>{{ $product->shop_name }}</strong></p>
            <div class="product-detail-price">
                <strong>₹{{ number_format((float) $product->price, 2) }}</strong>
                @if($product->compare_at_price && (float) $product->compare_at_price > (float) $product->price)
                    <del>₹{{ number_format((float) $product->compare_at_price, 2) }}</del>
                    <span class="discount-label">{{ (int) round((1 - (float) $product->price / (float) $product->compare_at_price) * 100) }}% off</span>
                @endif
            </div>
            <p class="product-stock-note"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> In stock — {{ (int) $product->stock_quantity }} available</p>
            <div class="product-detail-description">
                <h2>About this product</h2>
                <p>{!! nl2br(e($product->description)) !!}</p>
            </div>
            <div class="product-detail-delivery">
                <i class="fa-solid fa-truck-fast" aria-hidden="true"></i>
                <span><strong>Free delivery</strong><small>Cash on delivery available across India.</small></span>
            </div>
            <form class="product-purchase-form" method="post" action="{{ route('cart.update') }}">@csrf
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="product_id" value="{{ $product->id }}">
                <label for="product-quantity">Quantity</label>
                <input id="product-quantity" name="quantity" type="number" min="1" max="{{ $product->stock_quantity }}" value="1" required>
                <div class="product-detail-actions">
                    <button class="product-add-button" type="submit"><i class="fa-solid fa-bag-shopping" aria-hidden="true"></i> Add to cart</button>
                </div>
            </form>
            <p class="product-detail-note"><i class="fa-solid fa-lock" aria-hidden="true"></i> Secure checkout · Cash on delivery</p>
        </section>
    </div>
</section>
@endsection
