@extends('storefront.layout')
@section('title', 'Shop | DRAZOE')
@section('content')
<section class="shop-page collection-section"><div class="market-shell">
    <div class="shop-breadcrumb"><a href="{{ route('home') }}">Home</a><i class="fa-solid fa-chevron-right"></i><span>{{ $categoryName }}</span></div>
    <div class="market-section-heading shop-heading">
        <div><span class="section-kicker">{{ $selectedCategorySlugs ? 'SHOP BY CATEGORY' : 'DISCOVER SOMETHING NEW' }}</span><h1>{{ $categoryName }}</h1>@if($query)<p class="search-caption">Search results for "{{ $query }}"</p>@endif</div>
        <form class="sort-form" action="{{ route('shop') }}" method="get">
            @if($query)<input type="hidden" name="q" value="{{ $query }}">@endif
            @foreach($selectedCategorySlugs as $slug)<input type="hidden" name="categories[]" value="{{ $slug }}">@endforeach
            @foreach($selectedBrands as $brand)<input type="hidden" name="brands[]" value="{{ $brand }}">@endforeach
            @if($minPriceInput)<input type="hidden" name="min_price" value="{{ $minPriceInput }}">@endif
            @if($maxPriceInput)<input type="hidden" name="max_price" value="{{ $maxPriceInput }}">@endif
            @if($discountFilter)<input type="hidden" name="discount" value="{{ $discountFilter }}">@endif
            @if($ratingFilter)<input type="hidden" name="rating" value="{{ $ratingFilter }}">@endif
            <label for="sort-products">Sort by</label>
            <select id="sort-products" name="sort" onchange="this.form.submit()">
                <option value="newest" {{ $sort === 'newest' ? 'selected' : '' }}>Recommended</option>
                <option value="popular" {{ $sort === 'popular' ? 'selected' : '' }}>Popular</option>
                <option value="price_low" {{ $sort === 'price_low' ? 'selected' : '' }}>Price: low to high</option>
                <option value="price_high" {{ $sort === 'price_high' ? 'selected' : '' }}>Price: high to low</option>
            </select>
        </form>
    </div>

    <nav class="shop-categories" aria-label="Shop categories">
        <a class="{{ $category === '' && !$selectedCategorySlugs ? 'is-selected' : '' }}" href="{{ route('shop') }}">All products</a>
        @foreach($categories as $cat)
            <a class="{{ $category === $cat->slug ? 'is-selected' : '' }}" href="{{ route('shop', ['category' => $cat->slug]) }}">{{ $cat->name }}</a>
        @endforeach
    </nav>

    <div class="shop-content-layout">
        <aside class="shop-filters" aria-label="Product filters">
            <div class="shop-filters-heading"><h2>Filters</h2><a href="{{ $clearFiltersUrl }}">Clear all</a></div>
            <form class="shop-filters-form" action="{{ route('shop') }}" method="get">
                @if($query)<input type="hidden" name="q" value="{{ $query }}">@endif
                @if($sort)<input type="hidden" name="sort" value="{{ $sort }}">@endif
                <details class="shop-filter-group" open>
                    <summary>Categories</summary>
                    <div class="shop-filter-options">
                        @foreach($categories as $cat)
                            <label class="shop-filter-option"><input type="checkbox" name="categories[]" value="{{ $cat->slug }}" {{ in_array($cat->slug, $selectedCategorySlugs, true) ? 'checked' : '' }}><span>{{ $cat->name }}</span></label>
                        @endforeach
                    </div>
                </details>
                <details class="shop-filter-group" open>
                    <summary>Price</summary>
                    <div class="shop-price-inputs">
                        <label><span class="sr-only">Minimum price</span><span>₹</span><input type="number" name="min_price" min="0" step="0.01" value="{{ $minPriceInput }}" placeholder="{{ $priceBounds->minimum !== null ? number_format((float) $priceBounds->minimum, 0) : 'Min' }}"></label>
                        <span>to</span>
                        <label><span class="sr-only">Maximum price</span><span>₹</span><input type="number" name="max_price" min="0" step="0.01" value="{{ $maxPriceInput }}" placeholder="{{ $priceBounds->maximum !== null ? number_format((float) $priceBounds->maximum, 0) : 'Max' }}"></label>
                    </div>
                    @if($priceBounds->minimum !== null && $priceBounds->maximum !== null)<p class="shop-price-range">Available: ₹{{ number_format((float) $priceBounds->minimum, 0) }}–₹{{ number_format((float) $priceBounds->maximum, 0) }}</p>@endif
                </details>
                <details class="shop-filter-group">
                    <summary>Brand / store</summary>
                    <div class="shop-filter-options">
                        @foreach($availableBrands as $brand)
                            <label class="shop-filter-option"><input type="checkbox" name="brands[]" value="{{ $brand }}" {{ in_array($brand, $selectedBrands, true) ? 'checked' : '' }}><span>{{ $brand }}</span></label>
                        @endforeach
                        @if($availableBrands->isEmpty())<span class="shop-filter-empty">No brands available.</span>@endif
                    </div>
                </details>
                <details class="shop-filter-group" {{ $discountFilter ? 'open' : '' }}>
                    <summary>Discount</summary>
                    <label class="shop-filter-select-label" for="filter-discount">Minimum discount</label>
                    <select id="filter-discount" name="discount"><option value="">Any discount</option>@foreach(['10','20','30','50'] as $discount)<option value="{{ $discount }}" {{ $discountFilter === $discount ? 'selected' : '' }}>{{ $discount }}% and above</option>@endforeach</select>
                </details>
                <details class="shop-filter-group" {{ $ratingFilter ? 'open' : '' }}>
                    <summary>Customer ratings</summary>
                    <label class="shop-filter-select-label" for="filter-rating">Minimum rating</label>
                    <select id="filter-rating" name="rating"><option value="">Any rating</option><option value="4" {{ $ratingFilter === '4' ? 'selected' : '' }}>4★ and above</option><option value="3" {{ $ratingFilter === '3' ? 'selected' : '' }}>3★ and above</option></select>
                </details>
                <button class="shop-filter-apply" type="submit"><i class="fa-solid fa-sliders"></i><span>Apply filters</span></button>
            </form>
        </aside>

        <div class="shop-results">
            @if($products->isNotEmpty())
                <div class="product-grid">
                    @foreach($products as $product)
                        <article class="product-card">
                            <div class="product-image"><a href="{{ route('product', ['id' => $product->id]) }}"><img src="{{ $product->primary_image }}" alt="{{ $product->name }}" loading="lazy"></a></div>
                            <div class="product-meta"><span>{{ $product->category_name }}</span><span>{{ $product->shop_name }}</span></div>
                            <h3><a href="{{ route('product', ['id' => $product->id]) }}">{{ $product->name }}</a></h3>
                            <div class="product-price"><span>₹{{ number_format((float) $product->price, 0) }}</span></div>
                            <form class="product-cart-form" method="post" action="{{ route('cart.update') }}">@csrf<input type="hidden" name="action" value="add"><input type="hidden" name="product_id" value="{{ $product->id }}"><button type="submit">Add to cart</button></form>
                        </article>
                    @endforeach
                </div>
            @else
                <div class="quiet-empty">No products match your search just yet.</div>
            @endif
        </div>
    </div>
</div></section>
@endsection
