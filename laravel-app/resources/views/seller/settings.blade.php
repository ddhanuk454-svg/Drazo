@extends('seller.layout')
@section('title', 'Store settings | DRAZOE Seller Studio')
@section('section-title', 'Store settings')
@section('content')
<div class="seller-page-heading"><div><span class="seller-eyebrow">YOUR BRAND</span><h1>Store settings</h1><p>Shape how customers see your store.</p></div></div>
<form class="seller-form-card" method="post" action="{{ route('seller.settings.update') }}">
    @csrf @method('PUT')
    <div class="seller-form-grid">
        <label class="seller-field seller-field-wide"><span>Store name</span><input name="shop_name" maxlength="150" value="{{ old('shop_name', $seller->shop_name) }}" required></label>
        <label class="seller-field seller-field-wide"><span>Store description</span><textarea name="description" rows="6" maxlength="5000" placeholder="Tell customers what makes your store special.">{{ old('description', $seller->description) }}</textarea></label>
        <label class="seller-field seller-field-wide"><span>Store logo image URL <small>Optional</small></span><input name="logo_path" maxlength="500" value="{{ old('logo_path', $seller->logo_path) }}" placeholder="https://…"></label>
    </div>
    <div class="seller-form-footer"><span>Changes appear on your public store profile.</span><button class="seller-button" type="submit"><i class="fa-solid fa-check"></i> Save settings</button></div>
</form>
@endsection
