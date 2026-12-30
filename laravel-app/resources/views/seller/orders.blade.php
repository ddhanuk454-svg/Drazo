@extends('seller.layout')
@section('title', 'Orders | DRAZOE Seller Studio')
@section('section-title', 'Manage orders')
@section('content')
<div class="seller-page-heading"><div><span class="seller-eyebrow">FULFILMENT</span><h1>Manage orders</h1><p>Process your orders and keep customers informed.</p></div></div>
<section class="seller-panel seller-table-panel">
    @if($orders->isEmpty())
        <div class="seller-empty"><i class="fa-solid fa-clipboard-list"></i><strong>No orders to show</strong><span>Orders containing your products will appear here.</span></div>
    @else
        <div class="seller-table-wrap"><table class="seller-table seller-orders-table"><thead><tr><th>Order</th><th>Customer</th><th>Placed</th><th>Items</th><th>Your total</th><th>Status / action</th></tr></thead><tbody>
        @foreach($orders as $order)
            @php($nextStatus = ['pending' => 'confirmed', 'confirmed' => 'processing', 'processing' => 'shipped', 'shipped' => 'delivered'][$order->seller_status] ?? null)
            <tr>
                <td class="seller-order-number">#{{ $order->order_number }}<small>{{ $order->payment_status === 'pending' ? 'Cash on delivery' : ucfirst($order->payment_status) }}</small></td>
                <td>{{ $order->customer_name }}</td>
                <td>{{ \Illuminate\Support\Carbon::parse($order->placed_at)->format('M j, Y') }}</td>
                <td>{{ (int) ($itemCounts[$order->seller_order_id] ?? 0) }}</td>
                <td>₹{{ number_format((float) $order->seller_subtotal, 2) }}</td>
                <td>
                    <span class="seller-badge {{ \Illuminate\Support\Str::slug($order->seller_status) }}">{{ ucfirst($order->seller_status) }}</span>
                    @if($nextStatus && $seller->status === 'approved')
                        <form class="seller-order-action" method="post" action="{{ route('seller.orders.update', $order->seller_order_id) }}">@csrf @method('PUT')
                            <input type="hidden" name="status" value="{{ $nextStatus }}">
                            @if($nextStatus === 'shipped')<input name="tracking_number" maxlength="100" placeholder="Tracking no. (optional)" aria-label="Tracking number">@endif
                            <button class="seller-button seller-button-small" type="submit">Mark {{ $nextStatus }}</button>
                        </form>
                    @endif
                    @if($order->tracking_number)<small class="seller-tracking">Tracking: {{ $order->tracking_number }}</small>@endif
                </td>
            </tr>
        @endforeach
        </tbody></table></div>
        <div class="seller-pagination">{{ $orders->links() }}</div>
    @endif
</section>
@endsection
