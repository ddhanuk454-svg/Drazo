@extends('seller.layout')
@section('title', 'Overview | DRAZOE Seller Studio')
@section('section-title', 'Overview')
@section('content')
<div class="seller-page-heading">
    <div><span class="seller-eyebrow">YOUR BUSINESS AT A GLANCE</span><h1>Welcome back, {{ $seller->full_name }}</h1><p>Here’s how {{ $seller->shop_name }} is doing today.</p></div>
    @if($seller->status === 'approved')<a class="seller-button" href="{{ route('seller.products.create') }}"><i class="fa-solid fa-plus"></i> Add product</a>@endif
</div>
<section class="seller-stat-grid">
    <article class="seller-stat-card"><span class="seller-stat-icon pink"><i class="fa-solid fa-indian-rupee-sign"></i></span><span class="seller-stat-label">Net earnings</span><strong>₹{{ number_format((float) $earnings, 2) }}</strong><small><i class="fa-solid fa-arrow-trend-up"></i> After commission</small></article>
    <article class="seller-stat-card"><span class="seller-stat-icon purple"><i class="fa-solid fa-bag-shopping"></i></span><span class="seller-stat-label">Total orders</span><strong>{{ number_format($orderCount) }}</strong><small>Across your store</small></article>
    <article class="seller-stat-card"><span class="seller-stat-icon green"><i class="fa-solid fa-box"></i></span><span class="seller-stat-label">Products</span><strong>{{ number_format($productCount) }}</strong><small>{{ number_format((int) ($statusCounts['approved'] ?? 0)) }} live in store</small></article>
    <article class="seller-stat-card"><span class="seller-stat-icon amber"><i class="fa-solid fa-triangle-exclamation"></i></span><span class="seller-stat-label">Low stock</span><strong>{{ number_format($lowStockCount) }}</strong><small>5 or fewer units remaining</small></article>
</section>
<div class="seller-dashboard-grid">
    <section class="seller-panel seller-chart-panel">
        <div class="seller-panel-heading"><div><h2>Earnings overview</h2><p>Your net earnings over the last 7 days</p></div><span class="seller-panel-tag">LAST 7 DAYS</span></div>
        <div class="seller-chart" role="img" aria-label="Daily earnings over the last 7 days">
            @foreach($chart as $point)
                <div class="seller-chart-column">
                    <strong>₹{{ number_format($point['value'], 0) }}</strong>
                    <div class="seller-chart-track"><span style="height: {{ $point['value'] > 0 ? max(7, ($point['value'] / $chartMax) * 100) : 3 }}%"></span></div>
                    <small>{{ $point['label'] }}</small>
                </div>
            @endforeach
        </div>
    </section>
    <section class="seller-panel seller-status-panel">
        <div class="seller-panel-heading"><div><h2>Product status</h2><p>Review your catalogue health</p></div><a href="{{ route('seller.products') }}">View all</a></div>
        @foreach(['approved' => 'Live products', 'pending' => 'Under review', 'draft' => 'Drafts', 'rejected' => 'Needs attention'] as $status => $label)
            <div class="seller-status-row"><span><i class="seller-status-dot {{ $status }}"></i>{{ $label }}</span><strong>{{ (int) ($statusCounts[$status] ?? 0) }}</strong></div>
        @endforeach
    </section>
</div>
<section class="seller-panel seller-table-panel">
    <div class="seller-panel-heading"><div><h2>Recent orders</h2><p>Latest activity from your customers</p></div><a href="{{ route('seller.orders') }}">Manage orders <i class="fa-solid fa-arrow-right"></i></a></div>
    @if($recentOrders->isEmpty())
        <div class="seller-empty"><i class="fa-solid fa-receipt"></i><strong>No orders yet</strong><span>New orders for your products will appear here.</span></div>
    @else
        <div class="seller-table-wrap"><table class="seller-table"><thead><tr><th>Order</th><th>Customer</th><th>Date</th><th>Order total</th><th>Status</th></tr></thead><tbody>
            @foreach($recentOrders as $order)
                <tr><td class="seller-order-number">#{{ $order->order_number }}</td><td>{{ $order->customer_name }}</td><td>{{ \Illuminate\Support\Carbon::parse($order->placed_at)->format('M j, Y') }}</td><td>₹{{ number_format((float) $order->seller_subtotal, 2) }}</td><td><span class="seller-badge {{ \Illuminate\Support\Str::slug($order->seller_status) }}">{{ ucfirst($order->seller_status) }}</span></td></tr>
            @endforeach
        </tbody></table></div>
    @endif
</section>
@endsection
