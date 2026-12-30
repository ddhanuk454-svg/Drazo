@extends('seller.layout')
@section('title', 'Seller profile | DRAZOE Seller Studio')
@section('section-title', 'Seller profile')
@section('content')
<div class="seller-page-heading"><div><span class="seller-eyebrow">ACCOUNT DETAILS</span><h1>Seller profile</h1><p>Keep your account contact information current.</p></div></div>
<form class="seller-form-card seller-profile-card" method="post" action="{{ route('seller.profile.update') }}">
    @csrf @method('PUT')
    <div class="seller-form-grid">
        <label class="seller-field"><span>Full name</span><input name="full_name" maxlength="120" value="{{ old('full_name', $seller->full_name) }}" required></label>
        <label class="seller-field"><span>Phone number</span><input name="phone" type="tel" maxlength="30" value="{{ old('phone', $seller->phone) }}"></label>
        <label class="seller-field seller-field-wide"><span>Email address</span><input name="email" type="email" maxlength="190" value="{{ old('email', $seller->email) }}" required></label>
        <div class="seller-field"><span>Seller account status</span><div class="seller-profile-status"><span class="seller-badge {{ \Illuminate\Support\Str::slug($seller->status) }}">{{ ucfirst($seller->status) }}</span></div></div>
        <div class="seller-field"><span>Seller since</span><div class="seller-profile-status">{{ \Illuminate\Support\Carbon::parse($seller->created_at)->format('M j, Y') }}</div></div>
    </div>
    <div class="seller-form-footer"><span>Password management is handled by account support.</span><button class="seller-button" type="submit"><i class="fa-solid fa-check"></i> Save profile</button></div>
</form>
@endsection
