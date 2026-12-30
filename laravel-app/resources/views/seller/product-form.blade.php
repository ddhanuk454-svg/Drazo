@extends('seller.layout')
@section('title', ($product ? 'Edit product' : 'Add product') . ' | DRAZOE Seller Studio')
@section('section-title', $product ? 'Edit product' : 'Add product')
@section('content')
<div class="seller-page-heading">
    <div><span class="seller-eyebrow">PRODUCT CATALOGUE</span><h1>{{ $product ? 'Edit product' : 'Add a new product' }}</h1><p>Products are reviewed before they are visible in the storefront.</p></div>
    <a class="seller-button seller-button-light" href="{{ route('seller.products') }}"><i class="fa-solid fa-arrow-left"></i> Back to products</a>
</div>
<form class="seller-form-card" method="post" action="{{ $product ? route('seller.products.update', $product->id) : route('seller.products.store') }}">
    @csrf
    @if($product)@method('PUT')@endif
    <div class="seller-form-grid">
        <label class="seller-field seller-field-wide"><span>Product name</span><input name="name" maxlength="180" required value="{{ old('name', $product->name ?? '') }}" placeholder="e.g. Handmade ceramic planter"></label>
        <label class="seller-field"><span>Category</span><select name="category_id" required><option value="">Choose category</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected((string) old('category_id', $product->category_id ?? '') === (string) $category->id)>{{ $category->name }}</option>@endforeach</select></label>
        <label class="seller-field"><span>SKU <small>Optional</small></span><input name="sku" maxlength="80" value="{{ old('sku', $product->sku ?? '') }}" placeholder="Your stock code"></label>
        <label class="seller-field"><span>Selling price (₹)</span><input name="price" type="number" min="0.01" step="0.01" required value="{{ old('price', $product->price ?? '') }}"></label>
        <label class="seller-field"><span>Compare-at price (₹) <small>Optional</small></span><input name="compare_at_price" type="number" min="0.01" step="0.01" value="{{ old('compare_at_price', $product->compare_at_price ?? '') }}"></label>
        <label class="seller-field"><span>Available stock</span><input name="stock_quantity" type="number" min="0" max="1000000" required value="{{ old('stock_quantity', $product->stock_quantity ?? 0) }}"></label>
        <label class="seller-field seller-field-wide"><span>Product image URL <small>Optional</small></span><input name="primary_image" maxlength="500" value="{{ old('primary_image', $product->primary_image ?? '') }}" placeholder="https://…"></label>
        <label class="seller-field seller-field-wide"><span>Description</span><textarea name="description" rows="6" maxlength="20000" required placeholder="Describe the product, materials, dimensions and care details.">{{ old('description', $product->description ?? '') }}</textarea></label>
    </div>
    <div class="seller-form-footer"><span><i class="fa-solid fa-circle-info"></i> Submitting edits sends the listing back for review.</span><button class="seller-button" type="submit"><i class="fa-solid fa-check"></i> {{ $product ? 'Save changes' : 'Submit for review' }}</button></div>
</form>
@endsection
