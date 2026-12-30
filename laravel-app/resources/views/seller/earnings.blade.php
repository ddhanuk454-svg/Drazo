@extends('seller.layout')
@section('title', 'Earnings & payments | DRAZOE Seller Studio')
@section('section-title', 'Earnings & payments')
@section('content')
<div class="seller-page-heading"><div><span class="seller-eyebrow">MONEY MATTERS</span><h1>Earnings & payments</h1><p>Track gross sales, marketplace commission and your net earnings.</p></div></div>
<section class="seller-stat-grid seller-finance-stats">
    <article class="seller-stat-card"><span class="seller-stat-icon purple"><i class="fa-solid fa-chart-column"></i></span><span class="seller-stat-label">Gross sales</span><strong>₹{{ number_format((float) $summary->gross, 2) }}</strong><small>Before commission</small></article>
    <article class="seller-stat-card"><span class="seller-stat-icon amber"><i class="fa-solid fa-percent"></i></span><span class="seller-stat-label">Commission</span><strong>₹{{ number_format((float) $summary->commission, 2) }}</strong><small>{{ number_format((float) $seller->commission_rate, 2) }}% marketplace rate</small></article>
    <article class="seller-stat-card"><span class="seller-stat-icon green"><i class="fa-solid fa-wallet"></i></span><span class="seller-stat-label">Net earnings</span><strong>₹{{ number_format((float) $summary->net, 2) }}</strong><small>Your earnings after commission</small></article>
</section>
<section class="seller-panel seller-table-panel">
    <div class="seller-panel-heading"><div><h2>Order earnings</h2><p>Per-order settlement breakdown</p></div></div>
    @if($payments->isEmpty())
        <div class="seller-empty"><i class="fa-solid fa-wallet"></i><strong>No earnings yet</strong><span>Completed sales will be listed here.</span></div>
    @else
        <div class="seller-table-wrap"><table class="seller-table"><thead><tr><th>Order</th><th>Date</th><th>Gross</th><th>Commission</th><th>You earn</th><th>Payment</th></tr></thead><tbody>
        @foreach($payments as $payment)
            <tr><td class="seller-order-number">#{{ $payment->order_number }}</td><td>{{ \Illuminate\Support\Carbon::parse($payment->placed_at)->format('M j, Y') }}</td><td>₹{{ number_format((float) $payment->subtotal, 2) }}</td><td>₹{{ number_format((float) $payment->commission_amount, 2) }}</td><td class="seller-money-positive">₹{{ number_format((float) $payment->seller_earnings, 2) }}</td><td><span class="seller-badge {{ \Illuminate\Support\Str::slug($payment->payment_status) }}">{{ ucfirst($payment->payment_status) }}</span></td></tr>
        @endforeach
        </tbody></table></div>
        <div class="seller-pagination">{{ $payments->links() }}</div>
    @endif
</section>
@endsection
