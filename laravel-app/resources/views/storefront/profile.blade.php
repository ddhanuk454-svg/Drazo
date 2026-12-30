@extends('storefront.layout')
@section('title', 'Your account | DRAZOE')
@section('content')
<section class="account-page market-shell">
    <div class="account-heading"><span class="section-kicker">YOUR DRAZOE</span><h1>{{ $user->full_name }}</h1><p>{{ $user->email }}</p></div>
    <section class="account-card account-single-card">
        <p><strong>Account status:</strong> {{ ucfirst($user->status) }}</p>
        <form method="post" action="{{ route('logout') }}">@csrf<button class="account-primary-button" type="submit">Sign out</button></form>
    </section>
</section>
@endsection
