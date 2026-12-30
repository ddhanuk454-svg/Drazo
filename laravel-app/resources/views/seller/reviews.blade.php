@extends('seller.layout')
@section('title', 'Reviews & ratings | DRAZOE Seller Studio')
@section('section-title', 'Reviews & ratings')
@section('content')
<div class="seller-page-heading"><div><span class="seller-eyebrow">CUSTOMER FEEDBACK</span><h1>Reviews & ratings</h1><p>Published average rating: <strong class="seller-rating-value"><i class="fa-solid fa-star"></i> {{ $averageRating ? number_format((float) $averageRating, 1) : '—' }}</strong></p></div></div>
<section class="seller-panel seller-review-list">
    @if($reviews->isEmpty())
        <div class="seller-empty"><i class="fa-regular fa-star"></i><strong>No reviews yet</strong><span>Customer reviews for your products will show here.</span></div>
    @else
        @foreach($reviews as $review)
            <article class="seller-review">
                <div class="seller-review-top"><div><strong>{{ $review->customer_name }}</strong><span>{{ $review->product_name }}</span></div><div class="seller-review-rating" aria-label="{{ $review->rating }} out of 5 stars">@for($star = 1; $star <= 5; $star++)<i class="{{ $star <= $review->rating ? 'fa-solid' : 'fa-regular' }} fa-star"></i>@endfor</div></div>
                <div class="seller-review-meta"><span>{{ \Illuminate\Support\Carbon::parse($review->created_at)->format('M j, Y') }}</span><span class="seller-badge {{ \Illuminate\Support\Str::slug($review->status) }}">{{ ucfirst($review->status) }}</span></div>
                @if($review->title)<h3>{{ $review->title }}</h3>@endif
                @if($review->body)<p>{{ $review->body }}</p>@endif
            </article>
        @endforeach
        <div class="seller-pagination">{{ $reviews->links() }}</div>
    @endif
</section>
@endsection
