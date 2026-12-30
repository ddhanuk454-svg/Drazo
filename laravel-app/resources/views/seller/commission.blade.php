@extends('seller.layout')
@section('title', 'Commission | DRAZOE Seller Studio')
@section('section-title', 'Commission')
@section('content')
<div class="seller-page-heading"><div><span class="seller-eyebrow">TRANSPARENT PRICING</span><h1>Commission</h1><p>See how the marketplace fee is applied to your sales.</p></div></div>
<section class="seller-commission-hero">
    <span class="seller-stat-icon pink"><i class="fa-solid fa-percent"></i></span>
    <div><small>Your current marketplace rate</small><strong>{{ number_format((float) $seller->commission_rate, 2) }}%</strong><p>Commission is deducted from each order subtotal. The remaining amount is your seller earnings.</p></div>
</section>
<section class="seller-stat-grid seller-finance-stats">
    <article class="seller-stat-card"><span class="seller-stat-icon purple"><i class="fa-solid fa-coins"></i></span><span class="seller-stat-label">Sales volume</span><strong>₹{{ number_format((float) $summary->gross, 2) }}</strong><small>Total seller order value</small></article>
    <article class="seller-stat-card"><span class="seller-stat-icon amber"><i class="fa-solid fa-file-invoice-dollar"></i></span><span class="seller-stat-label">Commission paid</span><strong>₹{{ number_format((float) $summary->commission, 2) }}</strong><small>Marketplace fees to date</small></article>
    <article class="seller-stat-card"><span class="seller-stat-icon green"><i class="fa-solid fa-hand-holding-dollar"></i></span><span class="seller-stat-label">Net to you</span><strong>₹{{ number_format((float) $summary->net, 2) }}</strong><small>After marketplace fees</small></article>
</section>
<section class="seller-panel seller-table-panel">
    <div class="seller-panel-heading"><div><h2>Commission by order</h2><p>Order-level fee and earnings details</p></div></div>
    @if($orders->isEmpty())
        <div class="seller-empty"><i class="fa-solid fa-percent"></i><strong>No commission activity yet</strong><span>Commission breakdowns appear after your first sale.</span></div>
    @else
        <div class="seller-table-wrap"><table class="seller-table"><thead><tr><th>Order</th><th>Date</th><th>Subtotal</th><th>Rate</th><th>Fee</th><th>Net earnings</th></tr></thead><tbody>
        @foreach($orders as $order)
            <tr><td class="seller-order-number">#{{ $order->order_number }}</td><td>{{ \Illuminate\Support\Carbon::parse($order->placed_at)->format('M j, Y') }}</td><td>₹{{ number_format((float) $order->seller_subtotal, 2) }}</td><td>{{ number_format((float) $order->commission_rate, 2) }}%</td><td>₹{{ number_format((float) $order->commission_amount, 2) }}</td><td class="seller-money-positive">₹{{ number_format((float) $order->seller_earnings, 2) }}</td></tr>
        @endforeach
        </tbody></table></div>
        <div class="seller-pagination">{{ $orders->links() }}</div>
    @endif
</section>
@endsection
