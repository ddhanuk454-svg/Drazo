@extends('seller.layout')
@section('title', 'My products | DRAZOE Seller Studio')
@section('section-title', 'My products')
@section('content')
<div class="seller-page-heading">
    <div><span class="seller-eyebrow">CATALOGUE</span><h1>My products</h1><p>Manage your listings, visibility and pricing.</p></div>
    @if($seller->status === 'approved')<a class="seller-button" href="{{ route('seller.products.create') }}"><i class="fa-solid fa-plus"></i> Add product</a>@endif
</div>
<section class="seller-panel seller-table-panel">
    <form class="seller-filter-bar" method="get" action="{{ route('seller.products') }}">
        <label class="seller-search"><i class="fa-solid fa-magnifying-glass"></i><input name="q" value="{{ request('q') }}" placeholder="Search products"></label>
        <select name="status" aria-label="Filter by status"><option value="">All statuses</option>@foreach(['approved','pending','draft','rejected','archived'] as $status)<option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>@endforeach</select>
        <button class="seller-button seller-button-light" type="submit">Filter</button>
    </form>
    @if($products->isEmpty())
        <div class="seller-empty"><i class="fa-solid fa-box-open"></i><strong>No products found</strong><span>Add a product or adjust your filters.</span></div>
    @else
        <div class="seller-table-wrap"><table class="seller-table"><thead><tr><th>Product</th><th>Price</th><th>Stock</th><th>Sales</th><th>Status</th><th></th></tr></thead><tbody>
        @foreach($products as $product)
            <tr>
                <td><div class="seller-product-cell">@if($product->primary_image)<img src="{{ $product->primary_image }}" alt="">@else<span class="seller-product-placeholder"><i class="fa-regular fa-image"></i></span>@endif<span><strong>{{ $product->name }}</strong><small>{{ $product->category_name }}@if($product->sku) · SKU {{ $product->sku }}@endif</small></span></div></td>
                <td>₹{{ number_format((float) $product->price, 2) }}</td>
                <td><span class="{{ $product->stock_quantity <= 5 ? 'seller-low-stock' : '' }}">{{ number_format($product->stock_quantity) }}</span></td>
                <td>{{ number_format($product->sales_count) }}</td>
                <td><span class="seller-badge {{ \Illuminate\Support\Str::slug($product->status) }}">{{ ucfirst($product->status) }}</span></td>
                <td class="seller-table-actions"><a class="seller-icon-button" href="{{ route('seller.products.edit', $product->id) }}" aria-label="Edit {{ $product->name }}"><i class="fa-regular fa-pen-to-square"></i></a></td>
            </tr>
        @endforeach
        </tbody></table></div>
        <div class="seller-pagination">{{ $products->links() }}</div>
    @endif
</section>
@endsection
