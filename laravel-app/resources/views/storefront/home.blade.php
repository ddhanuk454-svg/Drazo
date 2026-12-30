@extends('storefront.layout')
@section('title', ($siteSettings['site_name'] ?? 'DRAZOE') . ' — Shop fashion, electronics, home & more')
@section('content')
<section class="market-hero market-shell">
    <div class="hero-message">
        <span class="hero-kicker">{{ $siteSettings['site_name'] ?? 'DRAZOE' }} BIG SAVING DAYS</span>
        <h1>{{ $siteSettings['homepage_heading'] ?? 'Everyday style. Extraordinary prices.' }}</h1>
        <p>{{ $siteSettings['homepage_subheading'] ?? 'Fresh finds for your wardrobe, your home and everything in between.' }}</p>
        <a class="shop-button" href="{{ route('shop') }}">Shop now <i class="fa-solid fa-arrow-right"></i></a>
        <div class="hero-price-note">Styles starting at <strong>₹149</strong></div>
    </div>
    @php
        $heroSlides = [
            ['src' => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/d/d9/DLF_Mall_of_India_from_inside.jpg/1280px-DLF_Mall_of_India_from_inside.jpg', 'alt' => 'Inside DLF Mall of India in Noida, India'],
            ['src' => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/4/49/DLF_Mall_of_India_from_inside_02.jpg/1280px-DLF_Mall_of_India_from_inside_02.jpg', 'alt' => 'Interior view of DLF Mall of India in Noida'],
            ['src' => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/3/31/DLF_Mall_of_India_from_inside_03.jpg/1280px-DLF_Mall_of_India_from_inside_03.jpg', 'alt' => 'Shopping area inside DLF Mall of India, Noida'],
            ['src' => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/8/8d/DLF_Mall_of_India_from_inside_04.jpg/1280px-DLF_Mall_of_India_from_inside_04.jpg', 'alt' => 'Another interior view of DLF Mall of India'],
            ['src' => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/1/1c/DLF_Mall_of_India_from_outside_01.jpg/1280px-DLF_Mall_of_India_from_outside_01.jpg', 'alt' => 'Exterior of DLF Mall of India in Noida, India'],
        ];
        foreach ($homepageBanners as $banner) {
            $heroSlides[] = [
                'src' => $banner->image_path,
                'alt' => $banner->title,
                'href' => $banner->link_url ?: route('shop'),
            ];
        }
    @endphp
    <div class="hero-photo">
        <div class="hero-slideshow" data-hero-slideshow data-hero-interval="1000">
            @foreach($heroSlides as $slideIndex => $slide)
                <a class="hero-slide{{ $slideIndex === 0 ? ' is-active' : '' }}" href="{{ $slide['href'] ?? route('shop') }}" aria-label="{{ $slide['alt'] }}" aria-hidden="{{ $slideIndex === 0 ? 'false' : 'true' }}" tabindex="{{ $slideIndex === 0 ? '0' : '-1' }}">
                    <img src="{{ $slide['src'] }}" alt="{{ $slide['alt'] }}" loading="{{ $slideIndex === 0 ? 'eager' : 'lazy' }}">
                </a>
            @endforeach
        </div>
        <div class="hero-slideshow-controls">
            <span class="hero-slide-count" aria-hidden="true"><span data-hero-slide-current>1</span> / {{ count($heroSlides) }}</span>
        </div>
    </div>
</section>
<section class="benefit-strip"><div class="market-shell benefit-items">
    <div><i class="fa-solid fa-tags"></i><span>Lowest prices</span></div>
    <div><i class="fa-solid fa-rotate-left"></i><span>7-day easy returns</span></div>
    <div><i class="fa-solid fa-money-bill-wave"></i><span>Cash on delivery</span></div>
    <div><i class="fa-solid fa-truck-fast"></i><span>Free delivery</span></div>
</div></section>
<section class="category-section market-shell" id="categories">
    <div class="market-section-heading"><div><span class="section-kicker">A LITTLE SOMETHING FOR EVERYONE</span><h2>Shop by category</h2></div></div>
    <div class="category-grid">
        @foreach($categories as $index => $category)
            <a class="category-card category-tone-{{ $index % 8 }}" href="{{ route('shop', ['category' => $category->slug]) }}">
                <span class="category-icon"><i class="fa-solid fa-bag-shopping"></i></span>
                <span class="category-name">{{ $category->name }}</span>
            </a>
        @endforeach
    </div>
</section>
<section class="collection-section" id="collection"><div class="market-shell">
    <div class="market-section-heading"><div><span class="section-kicker">HANDPICKED FOR YOU</span><h2>{{ $query !== '' ? 'Search results' : 'Trending near you' }}</h2></div></div>
    @if($products->isNotEmpty())
        <div class="product-grid">
            @foreach($products as $product)
                @php($productId = data_get($product, 'id'))
                <article class="product-card">
                    <div class="product-image">
                        @if($productId)<a href="{{ route('product', ['id' => $productId]) }}">@endif
                        @if(data_get($product, 'primary_image'))<img src="{{ data_get($product, 'primary_image') }}" alt="{{ data_get($product, 'name') }}" loading="lazy">@endif
                        @if($productId)</a>@endif
                    </div>
                    <div class="product-meta"><span>{{ data_get($product, 'category_name') }}</span><span>{{ data_get($product, 'shop_name') }}</span></div>
                    <h3>@if($productId)<a href="{{ route('product', ['id' => $productId]) }}">{{ data_get($product, 'name') }}</a>@else{{ data_get($product, 'name') }}@endif</h3>
                    <div class="product-price"><span>₹{{ number_format((float) data_get($product, 'price'), 0) }}</span></div>
                    @if($productId)
                        <form class="product-cart-form" method="post" action="{{ route('cart.update') }}">@csrf
                            <input type="hidden" name="action" value="add"><input type="hidden" name="product_id" value="{{ $productId }}">
                            <button type="submit">Add to cart</button>
                        </form>
                    @endif
                </article>
            @endforeach
        </div>
        @if($showingDemoProducts)<p class="demo-note">Sample items shown until your product catalogue is ready.</p>@endif
    @elseif(!$catalogueReady)
        <div class="setup-notice">Start MySQL and import <code>database/schema.sql</code> to search the live catalogue.</div>
    @else
        <div class="quiet-empty">No products match your search just yet.</div>
    @endif
</div></section>
@endsection
