@extends('admin.layout')
@section('title', 'Admin profile | DRAZOE')
@section('section-title', 'Admin profile')
@section('content')
<div class="admin-page-heading"><div><span class="admin-eyebrow">ACCOUNT SETTINGS</span><h1>Admin profile</h1><p>Update your administrator details and account password.</p></div></div>
@if(session('success'))<div class="admin-flash success" role="status"><i class="fa-solid fa-circle-check" aria-hidden="true"></i>{{ session('success') }}</div>@endif
@if(session('password_success'))<div class="admin-flash success" role="status"><i class="fa-solid fa-circle-check" aria-hidden="true"></i>{{ session('password_success') }}</div>@endif
@if($errors->any())<div class="admin-flash error" role="alert"><i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>{{ $errors->first() }}</div>@endif
<div class="admin-profile-grid">
    <section class="admin-panel admin-form-panel">
        <div class="admin-panel-heading"><div><h2>Profile details</h2><p>Contact details for your admin account.</p></div></div>
        <form class="admin-form" method="post" action="{{ route('admin.profile.update') }}">@csrf @method('PUT')
            <label class="admin-field" for="admin-full-name"><span>Full name</span><input id="admin-full-name" name="full_name" value="{{ old('full_name', $admin->full_name) }}" required></label>
            <label class="admin-field" for="admin-email"><span>Email address</span><input id="admin-email" type="email" name="email" value="{{ old('email', $admin->email) }}" required></label>
            <button type="submit" class="admin-primary-button">Save profile</button>
        </form>
    </section>
    <section class="admin-panel admin-form-panel">
        <div class="admin-panel-heading"><div><h2>Change password</h2><p>Use at least 12 characters.</p></div></div>
        <form class="admin-form" method="post" action="{{ route('admin.password.update') }}">@csrf
            <label class="admin-field" for="current-password"><span>Current password</span><input id="current-password" type="password" name="current_password" autocomplete="current-password" required></label>
            <label class="admin-field" for="new-password"><span>New password</span><input id="new-password" type="password" name="password" autocomplete="new-password" minlength="12" required></label>
            <label class="admin-field" for="confirm-password"><span>Confirm new password</span><input id="confirm-password" type="password" name="password_confirmation" autocomplete="new-password" minlength="12" required></label>
            <button type="submit" class="admin-primary-button">Change password</button>
        </form>
    </section>
</div>
@endsection
