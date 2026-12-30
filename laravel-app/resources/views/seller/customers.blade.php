@extends('seller.layout')
@section('title', 'Customers | DRAZOE Seller Studio')
@section('section-title', 'Customers')
@section('content')
<div class="seller-page-heading"><div><span class="seller-eyebrow">YOUR COMMUNITY</span><h1>Customers</h1><p>Customers who have ordered from {{ $seller->shop_name }}.</p></div></div>
<section class="seller-panel seller-table-panel">
    @if($customers->isEmpty())
        <div class="seller-empty"><i class="fa-solid fa-users"></i><strong>No customers yet</strong><span>Customer details will show up after your first sale.</span></div>
    @else
        <div class="seller-table-wrap"><table class="seller-table"><thead><tr><th>Customer</th><th>Contact</th><th>Orders</th><th>Lifetime spend</th><th>Last order</th></tr></thead><tbody>
        @foreach($customers as $customer)
            <tr><td><div class="seller-customer-cell"><span>{{ strtoupper(substr($customer->full_name, 0, 1)) }}</span><strong>{{ $customer->full_name }}</strong></div></td><td>{{ $customer->email }}@if($customer->phone)<small>{{ $customer->phone }}</small>@endif</td><td>{{ number_format($customer->order_count) }}</td><td>₹{{ number_format((float) $customer->spend, 2) }}</td><td>{{ \Illuminate\Support\Carbon::parse($customer->last_order)->format('M j, Y') }}</td></tr>
        @endforeach
        </tbody></table></div>
        <div class="seller-pagination">{{ $customers->links() }}</div>
    @endif
</section>
@endsection
