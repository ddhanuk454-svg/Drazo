@extends('admin.layout')
@section('title', 'Reports & analytics | DRAZOE')
@section('section-title', 'Reports')
@section('content')
<div class="admin-page-heading"><div><span class="admin-eyebrow">BUSINESS INTELLIGENCE</span><h1>Reports & analytics</h1><p>Export marketplace data as Excel-compatible CSV or print this page to PDF.</p></div><button class="admin-secondary-button" type="button" onclick="window.print()"><i class="fa-solid fa-file-pdf" aria-hidden="true"></i> Print / Save PDF</button></div>
<section class="admin-stat-grid">
    <article class="admin-stat-card"><span class="admin-stat-icon pink"><i class="fa-solid fa-indian-rupee-sign" aria-hidden="true"></i></span><span class="admin-stat-label">Delivered revenue</span><strong>₹{{ number_format((float) $report['revenue'], 2) }}</strong></article>
    <article class="admin-stat-card"><span class="admin-stat-icon purple"><i class="fa-solid fa-bag-shopping" aria-hidden="true"></i></span><span class="admin-stat-label">Orders</span><strong>{{ number_format($report['orders']) }}</strong></article>
    <article class="admin-stat-card"><span class="admin-stat-icon green"><i class="fa-solid fa-users" aria-hidden="true"></i></span><span class="admin-stat-label">Customers</span><strong>{{ number_format($report['customers']) }}</strong></article>
    <article class="admin-stat-card"><span class="admin-stat-icon amber"><i class="fa-solid fa-store" aria-hidden="true"></i></span><span class="admin-stat-label">Sellers</span><strong>{{ number_format($report['sellers']) }}</strong></article>
</section>
<section class="admin-panel admin-export-panel">
    <div class="admin-panel-heading"><div><h2>Export reports</h2><p>CSV files open in Excel and other spreadsheet apps.</p></div></div>
    <div class="admin-export-grid">
        @foreach(['orders' => 'Order report', 'users' => 'Customer & user report', 'products' => 'Product report', 'sellers' => 'Seller report', 'payments' => 'Payment report'] as $type => $label)
            <a class="admin-export-link" href="{{ route('admin.reports.export', ['type' => $type]) }}"><i class="fa-solid fa-file-csv" aria-hidden="true"></i><span>{{ $label }}</span><i class="fa-solid fa-download" aria-hidden="true"></i></a>
        @endforeach
    </div>
    <p class="admin-report-note">This project currently records cash-on-delivery orders and payment status only; payment exports do not initiate or reconcile a gateway transfer.</p>
</section>
@endsection
