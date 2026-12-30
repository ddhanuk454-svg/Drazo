@extends('seller.layout')
@section('title', 'Inventory | DRAZOE Seller Studio')
@section('section-title', 'Inventory')
@section('content')
<div class="seller-page-heading"><div><span class="seller-eyebrow">STOCK CONTROL</span><h1>Inventory management</h1><p>Keep stock levels accurate to avoid missed sales.</p></div></div>
<section class="seller-panel seller-table-panel">
    @if($products->isEmpty())
        <div class="seller-empty"><i class="fa-solid fa-boxes-stacked"></i><strong>No inventory yet</strong><span>Add products to start managing stock.</span></div>
    @else
        <div class="seller-table-wrap"><table class="seller-table"><thead><tr><th>Product</th><th>Listing status</th><th>Stock on hand</th><th>Update stock</th></tr></thead><tbody>
        @foreach($products as $product)
            <tr>
                <td><div class="seller-product-cell">@if($product->primary_image)<img src="{{ $product->primary_image }}" alt="">@else<span class="seller-product-placeholder"><i class="fa-regular fa-image"></i></span>@endif<span><strong>{{ $product->name }}</strong><small>{{ $product->sku ?: 'No SKU' }}</small></span></div></td>
                <td><span class="seller-badge {{ \Illuminate\Support\Str::slug($product->status) }}">{{ ucfirst($product->status) }}</span></td>
                <td><span class="{{ $product->stock_quantity <= 5 ? 'seller-low-stock' : '' }}">{{ number_format($product->stock_quantity) }} units</span>@if($product->stock_quantity <= 5)<small class="seller-inline-warning">Low stock</small>@endif</td>
                <td><form class="seller-inline-form" method="post" action="{{ route('seller.inventory.update', $product->id) }}">@csrf @method('PUT')<label class="sr-only" for="stock-{{ $product->id }}">Stock quantity for {{ $product->name }}</label><input id="stock-{{ $product->id }}" name="stock_quantity" type="number" min="0" max="1000000" value="{{ $product->stock_quantity }}" required><button class="seller-button seller-button-small" type="submit">Save</button></form></td>
            </tr>
        @endforeach
        </tbody></table></div>
        <div class="seller-pagination">{{ $products->links() }}</div>
    @endif
</section>
@endsection
