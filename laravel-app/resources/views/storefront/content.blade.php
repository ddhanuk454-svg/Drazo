@extends('storefront.layout')
@section('title', $title . ' | ' . ($siteSettings['site_name'] ?? 'DRAZOE'))
@section('content')
<section class="info-page market-shell">
    <div class="info-heading">
        <span class="section-kicker">{{ $siteSettings['site_name'] ?? 'DRAZOE' }}</span>
        <h1>{{ $title }}</h1>
    </div>
    <article class="about-card"><p>{!! nl2br(e($content)) !!}</p></article>
</section>
@endsection
