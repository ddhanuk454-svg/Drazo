@extends('admin.layout')
@section('title', 'Seller details | DRAZOE')
@section('section-title', 'Sellers')
@section('content')
<div class="admin-page-heading"><div><span class="admin-eyebrow">SELLER PERFORMANCE</span><h1>{{ $seller->shop_name }}</h1><p>{{ $seller->full_name }} · {{ $seller->email }} · {{ ucfirst($seller->status) }}</p></div></div>
<section class="admin-stat-grid admin-stat-grid-three">
    <article class="admin-stat-card"><span class="admin-stat-icon pink"><i class="fa-solid fa-box-open" aria-hidden="true"></i></span><span class="admin-stat-label">Products</span><strong>{{ number_format($stats['products']) }}</strong></article>
    <article class="admin-stat-card"><span class="admin-stat-icon purple"><i class="fa-solid fa-bag-shopping" aria-hidden="true"></i></span><span class="admin-stat-label">Seller orders</span><strong>{{ number_format($stats['orders']) }}</strong></article>
    <article class="admin-stat-card"><span class="admin-stat-icon green"><i class="fa-solid fa-indian-rupee-sign" aria-hidden="true"></i></span><span class="admin-stat-label">Seller earnings</span><strong>₹{{ number_format((float) $stats['earnings'], 2) }}</strong></article>
</section>
<section class="admin-panel admin-seller-controls">
    <div class="admin-panel-heading"><div><h2>Seller controls</h2><p>Approve, reject, suspend and manage commission.</p></div></div>
    <div class="admin-control-forms">
        <form method="post" action="{{ route('admin.sellers.status', $seller->user_id) }}">@csrf<label for="seller-status">Seller status</label><select id="seller-status" name="status"><option value="pending">Pending</option><option value="approved" @selected($seller->status === 'approved')>Approved</option><option value="rejected" @selected($seller->status === 'rejected')>Rejected</option><option value="suspended" @selected($seller->status === 'suspended')>Suspended</option></select><button class="admin-primary-button" type="submit">Save status</button></form>
        <form method="post" action="{{ route('admin.sellers.commission', $seller->user_id) }}">@csrf<label for="commission-rate">Commission rate (%)</label><input id="commission-rate" type="number" step="0.01" min="0" max="100" name="commission_rate" value="{{ $seller->commission_rate }}" required><button class="admin-primary-button" type="submit">Save commission</button></form>
    </div>
</section>
<section class="admin-panel admin-table-panel">
    <div class="admin-panel-heading"><div><h2>Recent seller orders</h2><p>Performance from the seller’s order history.</p></div></div>
    <div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Order</th><th>Status</th><th>Subtotal</th><th>Date</th></tr></thead><tbody>
        @forelse($recentOrders as $order)<tr><td class="admin-order-number">#{{ $order->order_number }}</td><td>{{ ucfirst($order->status) }}</td><td>₹{{ number_format((float) $order->subtotal, 2) }}</td><td>{{ \Illuminate\Support\Carbon::parse($order->placed_at)->format('M j, Y') }}</td></tr>
        @empty<tr><td colspan="4">No seller orders yet.</td></tr>@endforelse
    </tbody></table></div>
</section>
@endsection
