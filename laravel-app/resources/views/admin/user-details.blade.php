@extends('admin.layout')
@section('title', 'User details | DRAZOE')
@section('section-title', 'Users')
@section('content')
<div class="admin-page-heading"><div><span class="admin-eyebrow">ACCOUNT DETAILS</span><h1>{{ $user->full_name }}</h1><p>{{ $user->email }} · {{ ucfirst($user->role) }} · {{ ucfirst($user->status) }}</p></div><a class="admin-primary-link" href="{{ route('admin.users.edit', $user->id) }}">Edit account</a></div>
<section class="admin-panel admin-table-panel">
    <div class="admin-panel-heading"><div><h2>Order history</h2><p>Customer orders retained with the account.</p></div></div>
    @if($orders->isEmpty())<div class="admin-empty"><i class="fa-solid fa-receipt" aria-hidden="true"></i><strong>No orders</strong><span>This account has no order history.</span></div>
    @else<div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Order</th><th>Status</th><th>Payment</th><th>Total</th><th>Date</th></tr></thead><tbody>
        @foreach($orders as $order)<tr><td class="admin-order-number">#{{ $order->order_number }}</td><td>{{ ucfirst($order->status) }}</td><td>{{ ucfirst(str_replace('_', ' ', $order->payment_status)) }}</td><td>₹{{ number_format((float) $order->grand_total, 2) }}</td><td>{{ \Illuminate\Support\Carbon::parse($order->placed_at)->format('M j, Y') }}</td></tr>@endforeach
    </tbody></table></div>@endif
</section>
@endsection
