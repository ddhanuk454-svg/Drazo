@extends('admin.layout')
@section('title', 'Admin dashboard | DRAZOE')
@section('section-title', 'Overview')
@section('content')
<div class="admin-page-heading">
    <div><span class="admin-eyebrow">STORE OPERATIONS</span><h1>Admin dashboard</h1><p>Here’s the latest overview of your DRAZOE marketplace.</p></div>
    <a class="admin-store-link" href="{{ route('home') }}"><i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i> View storefront</a>
</div>
<section class="admin-stat-grid" aria-label="Store totals">
    <article class="admin-stat-card"><span class="admin-stat-icon pink"><i class="fa-solid fa-indian-rupee-sign" aria-hidden="true"></i></span><span class="admin-stat-label">Total revenue</span><strong>₹{{ number_format((float) $stats['revenue'], 2) }}</strong><small>Delivered orders</small></article>
    <article class="admin-stat-card"><span class="admin-stat-icon purple"><i class="fa-solid fa-bag-shopping" aria-hidden="true"></i></span><span class="admin-stat-label">Total orders</span><strong>{{ number_format($stats['orders']) }}</strong><small>All customer orders</small></article>
    <article class="admin-stat-card"><span class="admin-stat-icon green"><i class="fa-solid fa-box-open" aria-hidden="true"></i></span><span class="admin-stat-label">Total products</span><strong>{{ number_format($stats['products']) }}</strong><small>Across all sellers</small></article>
    <article class="admin-stat-card"><span class="admin-stat-icon amber"><i class="fa-solid fa-users" aria-hidden="true"></i></span><span class="admin-stat-label">Total customers</span><strong>{{ number_format($stats['customers']) }}</strong><small>Registered accounts</small></article>
    <article class="admin-stat-card"><span class="admin-stat-icon purple"><i class="fa-solid fa-store" aria-hidden="true"></i></span><span class="admin-stat-label">Total sellers</span><strong>{{ number_format($stats['sellers']) }}</strong><small>Seller profiles</small></article>
    <article class="admin-stat-card"><span class="admin-stat-icon amber"><i class="fa-solid fa-clock" aria-hidden="true"></i></span><span class="admin-stat-label">Pending orders</span><strong>{{ number_format($stats['pending_orders']) }}</strong><small>Awaiting action</small></article>
    <article class="admin-stat-card"><span class="admin-stat-icon pink"><i class="fa-solid fa-store" aria-hidden="true"></i></span><span class="admin-stat-label">Seller requests</span><strong>{{ number_format($stats['pending_sellers']) }}</strong><small>Awaiting review</small></article>
</section>
<div class="admin-dashboard-grid">
<section class="admin-panel admin-chart-panel">
    <div class="admin-panel-heading"><div><h2>Monthly sales</h2><p>Revenue from delivered orders · six months</p></div><strong>₹{{ number_format((float) $stats['month_revenue'], 2) }} this month</strong></div>
    <div class="admin-chart" role="img" aria-label="Monthly delivered sales">
        @foreach($monthlySales as $month)
            <div class="admin-chart-column"><strong>₹{{ number_format($month['value'], 0) }}</strong><div class="admin-chart-track"><span style="height: {{ $month['value'] > 0 ? max(5, ($month['value'] / $chartMax) * 100) : 2 }}%"></span></div><small>{{ $month['label'] }}</small></div>
        @endforeach
    </div>
</section>
<section class="admin-panel admin-attention-panel">
    <div class="admin-panel-heading"><div><h2>Needs attention</h2><p>Pending reviews across your store</p></div></div>
    <a class="admin-queue-row" href="{{ url('/admin/sellers?status=pending') }}"><span>Seller applications</span><strong>{{ number_format($stats['pending_sellers']) }}</strong></a>
    <a class="admin-queue-row" href="{{ url('/admin/products?status=pending') }}"><span>Product submissions</span><strong>{{ number_format($stats['pending_products']) }}</strong></a>
    <a class="admin-queue-row" href="{{ url('/admin/orders?status=pending') }}"><span>Pending orders</span><strong>{{ number_format($stats['pending_orders']) }}</strong></a>
</section>
</div>
<section class="admin-panel admin-table-panel">
    <div class="admin-panel-heading"><div><h2>Recent orders</h2><p>The latest orders placed by customers</p></div><span class="admin-panel-tag">LATEST 8</span></div>
    @if($recentOrders->isEmpty())
        <div class="admin-empty"><i class="fa-solid fa-receipt" aria-hidden="true"></i><strong>No orders yet</strong><span>Customer orders will appear here.</span></div>
    @else
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead><tr><th>Order</th><th>Customer</th><th>Date</th><th>Total</th><th>Status</th></tr></thead>
                <tbody>
                    @foreach($recentOrders as $order)
                        <tr>
                            <td class="admin-order-number">#{{ $order->order_number }}</td>
                            <td>{{ $order->customer_name }}</td>
                            <td>{{ \Illuminate\Support\Carbon::parse($order->placed_at)->format('M j, Y') }}</td>
                            <td>₹{{ number_format((float) $order->grand_total, 2) }}</td>
                            <td><span class="admin-status {{ \Illuminate\Support\Str::slug($order->status) }}">{{ ucfirst($order->status) }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
<section class="admin-panel admin-activity-panel">
    <div class="admin-panel-heading"><div><h2>Recent activities</h2><p>Administrator actions and marketplace updates</p></div></div>
    @forelse($recentActivities as $activity)
        <div class="admin-activity-row"><span class="admin-activity-dot"></span><div><strong>{{ $activity->description }}</strong><small>{{ $activity->admin_name ?: 'System' }} · {{ \Illuminate\Support\Carbon::parse($activity->created_at)->diffForHumans() }}</small></div></div>
    @empty
        <div class="admin-empty"><i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i><strong>No activity recorded yet</strong><span>Admin actions will appear here.</span></div>
    @endforelse
</section>
@endsection
