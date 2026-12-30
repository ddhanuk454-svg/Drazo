<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use App\Services\CustomerCart;

class StorefrontController extends Controller
{
    public function __construct(private CustomerCart $customerCart)
    {
    }

    private function categories()
    {
        try {
            $categories = DB::table('categories')
                ->where('is_active', 1)
                ->orderByRaw(
                    'CASE LOWER(slug) WHEN ? THEN 0 WHEN ? THEN 1 WHEN ? THEN 2 WHEN ? THEN 3 WHEN ? THEN 4 ELSE 5 END',
                    ['clothing', 'electronics', 'beauty-wellness', 'gifts', 'home-living']
                )
                ->orderBy('sort_order')
                ->orderBy('name')
                ->limit(8)
                ->get();

            return $categories->isNotEmpty()
                ? $categories
                : collect([
                    (object) ['name' => 'Clothing', 'slug' => 'clothing'],
                    (object) ['name' => 'Beauty & Wellness', 'slug' => 'beauty-wellness'],
                    (object) ['name' => 'Home & Living', 'slug' => 'home-living'],
                ]);
        } catch (\Throwable $exception) {
            report($exception);
            return collect([
                (object) ['name' => 'Clothing', 'slug' => 'clothing'],
                (object) ['name' => 'Beauty & Wellness', 'slug' => 'beauty-wellness'],
                (object) ['name' => 'Home & Living', 'slug' => 'home-living'],
            ]);
        }
    }

    public function home(Request $request)
    {
        $categories = $this->categories();
        $products = collect();
        $catalogueReady = true;
        $query = trim((string) $request->query('q', ''));
        $categorySlug = trim((string) $request->query('category', ''));
        $sort = (string) $request->query('sort', 'newest');

        try {
            $productQuery = DB::table('products as p')
                ->join('categories as c', 'c.id', '=', 'p.category_id')
                ->join('seller_profiles as sp', 'sp.user_id', '=', 'p.seller_id')
                ->where('p.status', 'approved')
                ->where('p.stock_quantity', '>', 0)
                ->where('sp.status', 'approved')
                ->select('p.id', 'p.name', 'p.slug', 'p.price', 'p.compare_at_price', 'p.primary_image', 'p.sales_count', 'p.is_featured', 'c.name as category_name', 'sp.shop_name');

            if ($query !== '') {
                $productQuery->where(function ($builder) use ($query) {
                    $builder->where('p.name', 'like', '%' . $query . '%')
                        ->orWhere('p.description', 'like', '%' . $query . '%')
                        ->orWhere('c.name', 'like', '%' . $query . '%')
                        ->orWhere('sp.shop_name', 'like', '%' . $query . '%');
                });
            }
            if ($categorySlug !== '') {
                $productQuery->where('c.slug', $categorySlug);
            }

            match ($sort) {
                'price_low' => $productQuery->orderByDesc('p.is_featured')->orderBy('p.price')->orderByDesc('p.id'),
                'price_high' => $productQuery->orderByDesc('p.is_featured')->orderByDesc('p.price')->orderByDesc('p.id'),
                'popular' => $productQuery->orderByDesc('p.is_featured')->orderByDesc('p.sales_count')->orderByDesc('p.created_at'),
                default => $productQuery->orderByDesc('p.is_featured')->orderByDesc('p.created_at'),
            };
            $products = $productQuery->limit(8)->get();
        } catch (\Throwable $exception) {
            report($exception);
            $catalogueReady = false;
        }

        $showingDemoProducts = $products->isEmpty() && $query === '' && $categorySlug === '';
        if ($showingDemoProducts) {
            $products = collect([
                ['name' => 'Floral Print Everyday Kurta Set', 'price' => 499, 'compare_at_price' => 899, 'primary_image' => 'https://images.unsplash.com/photo-1610030469983-98e550d6193c?auto=format&fit=crop&w=700&q=80', 'sales_count' => 24, 'category_name' => 'Women Ethnic', 'shop_name' => 'Aarvi Fashion'],
                ['name' => 'Classic Cotton Shirt for Men', 'price' => 399, 'compare_at_price' => 699, 'primary_image' => 'https://images.unsplash.com/photo-1596755094514-f87e34085b2c?auto=format&fit=crop&w=700&q=80', 'sales_count' => 18, 'category_name' => 'Men Fashion', 'shop_name' => 'Urban Loom'],
                ['name' => 'Minimal Everyday Shoulder Bag', 'price' => 349, 'compare_at_price' => 599, 'primary_image' => 'https://images.unsplash.com/photo-1584917865442-de89df76afd3?auto=format&fit=crop&w=700&q=80', 'sales_count' => 13, 'category_name' => 'Bags & Accessories', 'shop_name' => 'The Daily Edit'],
                ['name' => 'Glow Essentials Skincare Set', 'price' => 299, 'compare_at_price' => 499, 'primary_image' => 'https://images.unsplash.com/photo-1608248543803-ba4f8c70ae0b?auto=format&fit=crop&w=700&q=80', 'sales_count' => 31, 'category_name' => 'Beauty & Personal Care', 'shop_name' => 'Skin Rituals'],
            ]);
        }

        return view('storefront.home', compact('categories', 'products', 'catalogueReady', 'showingDemoProducts', 'query', 'categorySlug', 'sort'));
    }

    public function about()
    {
        return view('storefront.content', [
            'title' => 'About us',
            'content' => DB::table('website_settings')->where('setting_key', 'about_us')->value('setting_value')
                ?: 'We bring together everyday products from independent sellers, making it easier to discover great finds at prices you will love.',
            'categories' => $this->categories(),
        ]);
    }

    public function privacy()
    {
        return view('storefront.content', [
            'title' => 'Privacy policy',
            'content' => DB::table('website_settings')->where('setting_key', 'privacy_policy')->value('setting_value')
                ?: 'Our privacy policy will be published here. Contact us if you have questions about your personal information.',
            'categories' => $this->categories(),
        ]);
    }

    public function terms()
    {
        return view('storefront.content', [
            'title' => 'Terms & conditions',
            'content' => DB::table('website_settings')->where('setting_key', 'terms_conditions')->value('setting_value')
                ?: 'Our terms and conditions will be published here. Please contact us if you need assistance.',
            'categories' => $this->categories(),
        ]);
    }

    public function contact()
    {
        return view('storefront.contact', ['categories' => $this->categories()]);
    }

    public function submitContact(Request $request)
    {
        $validated = $request->validate([
            'sender_name' => ['required', 'string', 'max:120'],
            'sender_email' => ['required', 'email', 'max:190'],
            'subject' => ['required', 'string', 'max:180'],
            'message' => ['required', 'string', 'max:10000'],
        ]);
        DB::table('support_tickets')->insert([
            'user_id' => $request->session()->get('user_id') ?: null,
            'sender_name' => trim($validated['sender_name']),
            'sender_email' => strtolower(trim($validated['sender_email'])),
            'subject' => trim($validated['subject']),
            'message' => trim($validated['message']),
            'status' => 'open',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('contact')->with('contact_success', 'Your message has been sent to our support team.');
    }

    public function shop(Request $request)
    {
        $categories = $this->categories();
        $query = trim((string) $request->query('q', ''));
        $category = trim((string) $request->query('category', ''));
        $sort = (string) $request->query('sort', 'newest');
        $selectedCategorySlugs = array_values(array_filter((array) $request->query('categories', []), 'is_string'));
        $selectedBrands = array_values(array_filter((array) $request->query('brands', []), 'is_string'));
        $minPriceInput = trim((string) $request->query('min_price', ''));
        $maxPriceInput = trim((string) $request->query('max_price', ''));
        $discountFilter = trim((string) $request->query('discount', ''));
        $ratingFilter = trim((string) $request->query('rating', ''));
        $availableBrands = collect();
        $priceBounds = (object) ['minimum' => null, 'maximum' => null];
        $products = collect();

        try {
            $facetQuery = DB::table('products as p')
                ->join('categories as c', 'c.id', '=', 'p.category_id')
                ->join('seller_profiles as sp', 'sp.user_id', '=', 'p.seller_id')
                ->where('p.status', 'approved')
                ->where('p.stock_quantity', '>', 0)
                ->where('sp.status', 'approved');

            if ($query !== '') {
                $facetQuery->where(function ($builder) use ($query) {
                    $builder->where('p.name', 'like', '%' . $query . '%')
                        ->orWhere('p.description', 'like', '%' . $query . '%');
                });
            }

            $availableCategorySlugs = $categories->pluck('slug')->all();
            $selectedCategorySlugs = array_values(array_intersect($selectedCategorySlugs, $availableCategorySlugs));
            if ($category !== '' && !in_array($category, $selectedCategorySlugs, true)) {
                $selectedCategorySlugs[] = $category;
            }
            if ($selectedCategorySlugs !== []) {
                $facetQuery->whereIn('c.slug', $selectedCategorySlugs);
            }

            $availableBrands = $facetQuery->reorder()
                ->select('sp.shop_name')
                ->distinct()
                ->orderBy('sp.shop_name')
                ->limit(40)
                ->pluck('sp.shop_name');
            $selectedBrands = array_values(array_intersect($selectedBrands, $availableBrands->all()));
            $boundsQuery = DB::table('products as p')
                ->join('categories as c', 'c.id', '=', 'p.category_id')
                ->join('seller_profiles as sp', 'sp.user_id', '=', 'p.seller_id')
                ->where('p.status', 'approved')
                ->where('p.stock_quantity', '>', 0)
                ->where('sp.status', 'approved');
            if ($query !== '') {
                $boundsQuery->where(function ($builder) use ($query) {
                    $builder->where('p.name', 'like', '%' . $query . '%')
                        ->orWhere('p.description', 'like', '%' . $query . '%');
                });
            }
            if ($selectedCategorySlugs !== []) {
                $boundsQuery->whereIn('c.slug', $selectedCategorySlugs);
            }
            $bounds = $boundsQuery->selectRaw('MIN(p.price) as minimum, MAX(p.price) as maximum')->first();
            if ($bounds) {
                $priceBounds = $bounds;
            }

            $productQuery = DB::table('products as p')
                ->join('categories as c', 'c.id', '=', 'p.category_id')
                ->join('seller_profiles as sp', 'sp.user_id', '=', 'p.seller_id')
                ->where('p.status', 'approved')
                ->where('p.stock_quantity', '>', 0)
                ->where('sp.status', 'approved')
                ->select('p.id', 'p.name', 'p.price', 'p.compare_at_price', 'p.primary_image', 'p.sales_count', 'c.name as category_name', 'sp.shop_name');

            if ($query !== '') {
                $productQuery->where(function ($builder) use ($query) {
                    $builder->where('p.name', 'like', '%' . $query . '%')->orWhere('p.description', 'like', '%' . $query . '%');
                });
            }
            if ($category !== '') {
                $selectedCategorySlugs = array_values(array_unique(array_merge($selectedCategorySlugs, [$category])));
            }
            if ($selectedCategorySlugs !== []) {
                $productQuery->whereIn('c.slug', $selectedCategorySlugs);
            }
            if ($selectedBrands !== []) {
                $productQuery->whereIn('sp.shop_name', $selectedBrands);
            }
            if (preg_match('/^[0-9]{1,10}(?:\.[0-9]{1,2})?$/', $minPriceInput) === 1) {
                $productQuery->where('p.price', '>=', (float) $minPriceInput);
            } else {
                $minPriceInput = '';
            }
            if (preg_match('/^[0-9]{1,10}(?:\.[0-9]{1,2})?$/', $maxPriceInput) === 1) {
                $productQuery->where('p.price', '<=', (float) $maxPriceInput);
            } else {
                $maxPriceInput = '';
            }
            if (in_array($discountFilter, ['10', '20', '30', '50'], true)) {
                $productQuery->where('p.compare_at_price', '>', DB::raw('p.price'))
                    ->whereRaw('((p.compare_at_price - p.price) / p.compare_at_price) >= ?', [(int) $discountFilter / 100]);
            } else {
                $discountFilter = '';
            }
            if (!in_array($ratingFilter, ['3', '4'], true)) {
                $ratingFilter = '';
            }
            match ($sort) {
                'price_low' => $productQuery->orderBy('p.price'),
                'price_high' => $productQuery->orderByDesc('p.price'),
                'popular' => $productQuery->orderByDesc('p.sales_count'),
                default => $productQuery->orderByDesc('p.created_at'),
            };
            $products = $productQuery->limit(32)->get();
        } catch (\Throwable $exception) {
            report($exception);
        }

        $categoryName = $category !== ''
            ? ($categories->first(fn ($item) => $item->slug === $category)->name ?? 'All products')
            : 'All products';
        $clearFiltersUrl = route('shop') . ($query !== '' ? '?q=' . rawurlencode($query) : '');

        return view('storefront.shop', compact(
            'categories', 'products', 'query', 'category', 'categoryName', 'sort',
            'selectedCategorySlugs', 'selectedBrands', 'availableBrands', 'priceBounds',
            'minPriceInput', 'maxPriceInput', 'discountFilter', 'ratingFilter', 'clearFiltersUrl'
        ));
    }

    public function suggestions(Request $request)
    {
        $query = trim((string) $request->query('q', ''));
        if (strlen($query) < 2) {
            return response()->json([]);
        }
        try {
            $products = DB::table('products as p')
                ->join('categories as c', 'c.id', '=', 'p.category_id')
                ->where('p.status', 'approved')
                ->where('p.stock_quantity', '>', 0)
                ->where('p.name', 'like', '%' . $query . '%')
                ->select('p.id', 'p.name', 'p.primary_image', 'p.price', 'c.name as category_name', 'c.slug as category_slug')
                ->limit(6)
                ->get();

            return response()->json(['results' => $products->map(fn ($product) => [
                'name' => $product->name,
                'category' => $product->category_name,
                'price' => number_format((float) $product->price, 0),
                'url' => route('product', ['id' => $product->id]),
            ])]);
        } catch (\Throwable $exception) {
            return response()->json([]);
        }
    }

    public function product(int $id)
    {
        $product = DB::table('products as p')
            ->join('categories as c', 'c.id', '=', 'p.category_id')
            ->join('seller_profiles as sp', 'sp.user_id', '=', 'p.seller_id')
            ->where('p.id', $id)
            ->where('p.status', 'approved')
            ->where('sp.status', 'approved')
            ->select('p.*', 'c.name as category_name', 'c.slug as category_slug', 'sp.shop_name')
            ->first();

        abort_if(!$product, 404);
        return view('storefront.product', ['product' => $product, 'categories' => $this->categories()]);
    }

    private function cartItems(Request $request)
    {
        $items = collect();
        $userId = $request->session()->get('user_id');
        if ($userId) {
            $items = DB::table('cart_items as ci')
                ->join('carts as ca', 'ca.id', '=', 'ci.cart_id')
                ->join('products as p', 'p.id', '=', 'ci.product_id')
                ->join('seller_profiles as sp', 'sp.user_id', '=', 'p.seller_id')
                ->where('ca.user_id', $userId)
                ->select('p.id as product_id', 'p.name', 'p.price', 'p.primary_image', 'p.stock_quantity', 'p.status', 'sp.status as seller_status', 'ci.quantity')
                ->get();
        } else {
            $guestCart = (array) $request->session()->get('cart', []);
            if ($guestCart) {
                $items = DB::table('products as p')
                    ->join('seller_profiles as sp', 'sp.user_id', '=', 'p.seller_id')
                    ->whereIn('p.id', array_keys($guestCart))
                    ->select('p.id as product_id', 'p.name', 'p.price', 'p.primary_image', 'p.stock_quantity', 'p.status', 'sp.status as seller_status')
                    ->get()
                    ->map(function ($item) use ($guestCart) {
                        $item->quantity = (int) ($guestCart[$item->product_id] ?? 1);
                        return $item;
                    });
            }
        }
        return $items;
    }

    public function cart(Request $request)
    {
        $items = $this->cartItems($request);
        $subtotal = $items->sum(fn ($item) => $item->status === 'approved' && $item->seller_status === 'approved' ? (float) $item->price * (int) $item->quantity : 0);
        return view('storefront.cart', ['items' => $items, 'subtotal' => $subtotal, 'categories' => $this->categories()]);
    }

    public function checkout(Request $request)
    {
        $userId = (int) $request->session()->get('user_id', 0);
        if ($userId < 1) {
            $request->session()->put('checkout_after_login', true);
            return redirect()->route('login');
        }

        $items = $this->cartItems($request);
        if ($items->isEmpty()) {
            return redirect()->route('cart')->withErrors(['cart' => 'Your cart is empty.']);
        }

        $itemsAvailable = $items->every(fn ($item) => $item->status === 'approved'
            && $item->seller_status === 'approved'
            && (int) $item->stock_quantity >= (int) $item->quantity);
        $subtotal = $items->sum(fn ($item) => $item->status === 'approved'
            && $item->seller_status === 'approved'
            && (int) $item->stock_quantity >= (int) $item->quantity
                ? (float) $item->price * (int) $item->quantity
                : 0);
        $user = DB::table('users')->where('id', $userId)->first(['full_name', 'phone']);
        $coupon = null;
        $discount = 0.0;
        $couponCode = $request->session()->get('checkout_coupon');
        if (is_string($couponCode) && $couponCode !== '') {
            $coupon = DB::table('coupons')->where('code', $couponCode)->where('is_active', 1)->first();
            if ($coupon && $this->couponIsValid($coupon, $subtotal)) {
                $discount = $this->couponDiscount($coupon, $subtotal);
            } else {
                $request->session()->forget('checkout_coupon');
                $coupon = null;
            }
        }

        return view('storefront.checkout', [
            'items' => $items,
            'subtotal' => $subtotal,
            'itemsAvailable' => $itemsAvailable,
            'coupon' => $coupon,
            'discount' => $discount,
            'grandTotal' => max(0, $subtotal - $discount),
            'user' => $user,
            'categories' => $this->categories(),
        ]);
    }

    public function applyCoupon(Request $request)
    {
        if ((int) $request->session()->get('user_id', 0) < 1) {
            return redirect()->route('login');
        }
        $validated = $request->validate(['code' => ['required', 'string', 'max:40']]);
        $items = $this->cartItems($request);
        $subtotal = $items->sum(fn ($item) => $item->status === 'approved'
            && $item->seller_status === 'approved'
            && (int) $item->stock_quantity >= (int) $item->quantity
                ? (float) $item->price * (int) $item->quantity
                : 0);
        $coupon = DB::table('coupons')->where('code', strtoupper(trim($validated['code'])))->where('is_active', 1)->first();
        if (! $coupon || ! $this->couponIsValid($coupon, $subtotal)) {
            return back()->withErrors(['coupon' => 'This coupon is invalid, expired or does not meet its minimum order.']);
        }
        $request->session()->put('checkout_coupon', $coupon->code);

        return redirect()->route('checkout')->with('coupon_success', 'Coupon applied successfully.');
    }

    public function removeCoupon(Request $request)
    {
        $request->session()->forget('checkout_coupon');

        return redirect()->route('checkout')->with('coupon_success', 'Coupon removed.');
    }

    public function placeOrder(Request $request)
    {
        $userId = (int) $request->session()->get('user_id', 0);
        if ($userId < 1) {
            $request->session()->put('checkout_after_login', true);
            return redirect()->route('login');
        }

        $validated = $request->validate([
            'recipient_name' => 'required|string|max:120',
            'phone' => 'required|string|max:30',
            'address_line1' => 'required|string|max:190',
            'address_line2' => 'nullable|string|max:190',
            'city' => 'required|string|max:100',
            'state_region' => 'required|string|max:100',
            'postal_code' => ['required', 'string', 'regex:/^[1-9][0-9]{5}$/'],
            'customer_note' => 'nullable|string|max:1000',
        ]);

        $couponCode = $request->session()->get('checkout_coupon');
        $orderNumber = DB::transaction(function () use ($validated, $userId, $couponCode) {
            $items = DB::table('cart_items as ci')
                ->join('carts as ca', 'ca.id', '=', 'ci.cart_id')
                ->join('products as p', 'p.id', '=', 'ci.product_id')
                ->join('seller_profiles as sp', 'sp.user_id', '=', 'p.seller_id')
                ->where('ca.user_id', $userId)
                ->orderBy('p.id')
                ->lockForUpdate()
                ->get([
                    'p.id', 'p.seller_id', 'p.name', 'p.sku', 'p.price',
                    'p.stock_quantity', 'p.status', 'sp.status as seller_status',
                    'sp.commission_rate', 'ci.quantity', 'ci.cart_id',
                ]);

            if ($items->isEmpty()) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'cart' => 'Your cart is empty.',
                ]);
            }

            $subtotal = 0.0;
            $sellerTotals = [];
            foreach ($items as $item) {
                if ($item->status !== 'approved' || $item->seller_status !== 'approved' || (int) $item->stock_quantity < (int) $item->quantity) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'cart' => $item->name . ' is unavailable or has insufficient stock. Please review your cart.',
                    ]);
                }

                $lineTotal = round((float) $item->price * (int) $item->quantity, 2);
                $subtotal = round($subtotal + $lineTotal, 2);
                $sellerId = (int) $item->seller_id;
                if (!isset($sellerTotals[$sellerId])) {
                    $sellerTotals[$sellerId] = ['commission_rate' => (float) $item->commission_rate, 'subtotal' => 0.0];
                }
                $sellerTotals[$sellerId]['subtotal'] = round($sellerTotals[$sellerId]['subtotal'] + $lineTotal, 2);
            }

            $coupon = null;
            $discount = 0.0;
            if (is_string($couponCode) && $couponCode !== '') {
                $coupon = DB::table('coupons')->where('code', $couponCode)->where('is_active', 1)->lockForUpdate()->first();
                if (! $coupon || ! $this->couponIsValid($coupon, $subtotal)) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'coupon' => 'Your coupon is no longer valid. Remove it and review your order total.',
                    ]);
                }
                $discount = $this->couponDiscount($coupon, $subtotal);
            }
            $grandTotal = max(0, round($subtotal - $discount, 2));

            $addressId = DB::table('addresses')->insertGetId([
                'user_id' => $userId,
                'label' => 'Home',
                'recipient_name' => trim($validated['recipient_name']),
                'phone' => trim($validated['phone']),
                'address_line1' => trim($validated['address_line1']),
                'address_line2' => isset($validated['address_line2']) ? trim($validated['address_line2']) : null,
                'city' => trim($validated['city']),
                'state_region' => trim($validated['state_region']),
                'postal_code' => $validated['postal_code'],
                'country_code' => 'IN',
            ]);

            $orderNumber = 'DRZ' . date('ymd') . strtoupper(bin2hex(random_bytes(8)));
            $orderId = DB::table('orders')->insertGetId([
                'order_number' => $orderNumber,
                'customer_id' => $userId,
                'address_id' => $addressId,
                'subtotal' => number_format($subtotal, 2, '.', ''),
                'shipping_total' => '0.00',
                'tax_total' => '0.00',
                'grand_total' => number_format($grandTotal, 2, '.', ''),
                'currency' => 'INR',
                'customer_note' => isset($validated['customer_note']) ? trim($validated['customer_note']) : null,
            ]);

            $sellerOrderIds = [];
            foreach ($sellerTotals as $sellerId => $sellerTotal) {
                $commission = round($sellerTotal['subtotal'] * $sellerTotal['commission_rate'] / 100, 2);
                $sellerOrderIds[$sellerId] = DB::table('seller_orders')->insertGetId([
                    'order_id' => $orderId,
                    'seller_id' => $sellerId,
                    'subtotal' => number_format($sellerTotal['subtotal'], 2, '.', ''),
                    'commission_rate' => number_format($sellerTotal['commission_rate'], 2, '.', ''),
                    'commission_amount' => number_format($commission, 2, '.', ''),
                    'seller_earnings' => number_format($sellerTotal['subtotal'] - $commission, 2, '.', ''),
                ]);
            }

            foreach ($items as $item) {
                $quantity = (int) $item->quantity;
                $lineTotal = round((float) $item->price * $quantity, 2);
                DB::table('order_items')->insert([
                    'seller_order_id' => $sellerOrderIds[(int) $item->seller_id],
                    'product_id' => (int) $item->id,
                    'product_name' => $item->name,
                    'product_sku' => $item->sku,
                    'unit_price' => number_format((float) $item->price, 2, '.', ''),
                    'quantity' => $quantity,
                    'line_total' => number_format($lineTotal, 2, '.', ''),
                ]);
                DB::table('products')->where('id', $item->id)->decrement('stock_quantity', $quantity);
                DB::table('products')->where('id', $item->id)->increment('sales_count', $quantity);
            }

            DB::table('payments')->insert([
                'order_id' => $orderId,
                'method' => 'cod',
                'provider' => 'Cash on delivery',
                'amount' => number_format($grandTotal, 2, '.', ''),
                'currency' => 'INR',
                'status' => 'pending',
            ]);
            if ($coupon) {
                DB::table('coupon_redemptions')->insert([
                    'coupon_id' => $coupon->id,
                    'order_id' => $orderId,
                    'user_id' => $userId,
                    'discount_amount' => number_format($discount, 2, '.', ''),
                    'created_at' => now(),
                ]);
                DB::table('coupons')->where('id', $coupon->id)->increment('usage_count');
            }
            DB::table('cart_items')->where('cart_id', $items->first()->cart_id)->delete();

            return $orderNumber;
        });
        $request->session()->forget('checkout_coupon');

        return redirect()->route('cart')->with('success', 'Order ' . $orderNumber . ' placed successfully. Pay cash on delivery.');
    }

    private function couponIsValid(object $coupon, float $subtotal): bool
    {
        return (float) $subtotal >= (float) $coupon->minimum_order
            && (! $coupon->usage_limit || (int) $coupon->usage_count < (int) $coupon->usage_limit)
            && (! $coupon->starts_at || now()->gte($coupon->starts_at))
            && (! $coupon->ends_at || now()->lte($coupon->ends_at));
    }

    private function couponDiscount(object $coupon, float $subtotal): float
    {
        $discount = $coupon->discount_type === 'percent'
            ? $subtotal * min(100, (float) $coupon->discount_value) / 100
            : (float) $coupon->discount_value;

        return round(min($subtotal, $discount), 2);
    }

    public function cartUpdate(Request $request)
    {
        $validated = $request->validate([
            'action' => 'required|in:add,update,remove',
            'product_id' => 'required|integer|min:1',
            'quantity' => 'nullable|integer|min:1',
        ]);
        $productId = (int) $validated['product_id'];
        $userId = $request->session()->get('user_id');

        if ($userId) {
            try {
                $cart = DB::table('carts')->where('user_id', $userId)->first();
                if (!$cart) {
                    $cartId = DB::table('carts')->insertGetId(['user_id' => $userId, 'created_at' => now(), 'updated_at' => now()]);
                } else {
                    $cartId = $cart->id;
                }
                $existing = DB::table('cart_items')->where('cart_id', $cartId)->where('product_id', $productId)->first();
                if ($validated['action'] === 'remove') {
                    DB::table('cart_items')->where('cart_id', $cartId)->where('product_id', $productId)->delete();
                } elseif ($validated['action'] === 'update') {
                    DB::table('cart_items')->where('cart_id', $cartId)->where('product_id', $productId)->update(['quantity' => $validated['quantity'] ?? 1, 'updated_at' => now()]);
                } elseif ($existing) {
                    DB::table('cart_items')->where('id', $existing->id)->update(['quantity' => (int) $existing->quantity + ($validated['quantity'] ?? 1), 'updated_at' => now()]);
                } else {
                    DB::table('cart_items')->insert(['cart_id' => $cartId, 'product_id' => $productId, 'quantity' => $validated['quantity'] ?? 1, 'created_at' => now(), 'updated_at' => now()]);
                }
            } catch (\Throwable $exception) {
                report($exception);
                return back()->withErrors(['cart' => 'Your cart could not be updated right now.']);
            }
        } else {
            $cart = (array) $request->session()->get('cart', []);
            if ($validated['action'] === 'remove') {
                unset($cart[$productId]);
            } elseif ($validated['action'] === 'update') {
                $cart[$productId] = (int) ($validated['quantity'] ?? 1);
            } else {
                $cart[$productId] = (int) ($cart[$productId] ?? 0) + (int) ($validated['quantity'] ?? 1);
            }
            $request->session()->put('cart', $cart);
        }
        return redirect()->route('cart')->with('success', 'Cart updated.');
    }

    public function loginForm() { return view('storefront.login', ['categories' => $this->categories()]); }

    public function login(Request $request)
    {
        $validated = $request->validate(['email' => 'required|email', 'password' => 'required']);
        $user = DB::table('users')
            ->where('email', strtolower(trim($validated['email'])))
            ->where('role', 'customer')
            ->where('status', 'active')
            ->first();
        if (!$user || !Hash::check($validated['password'], $user->password_hash)) {
            return back()->withErrors(['email' => 'Email or password is incorrect.'])->withInput();
        }
        DB::table('users')->where('id', $user->id)->update(['last_login_at' => now()]);
        $request->session()->regenerate();
        $request->session()->put('user_id', $user->id);
        $request->session()->put('user_name', $user->full_name);

        $this->customerCart->mergeGuestCart((int) $user->id, (array) $request->session()->get('cart', []));
        $request->session()->forget('cart');
        if ($request->session()->pull('checkout_after_login')) {
            return redirect()->route('checkout');
        }
        return redirect()->route('profile');
    }

    public function registerForm() { return view('storefront.register', ['categories' => $this->categories()]); }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'full_name' => 'required|string|max:120',
            'email' => 'required|email|max:190',
            'password' => 'required|string|min:8|confirmed',
        ]);
        $email = strtolower(trim($validated['email']));
        if (DB::table('users')->where('email', $email)->exists()) {
            return back()->withErrors(['email' => 'An account with this email already exists.'])->withInput();
        }
        $userId = DB::table('users')->insertGetId([
            'full_name' => trim($validated['full_name']),
            'email' => $email,
            'password_hash' => Hash::make($validated['password']),
            'role' => 'customer',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $request->session()->regenerate();
        $request->session()->put('user_id', $userId);
        $request->session()->put('user_name', trim($validated['full_name']));
        $this->customerCart->mergeGuestCart((int) $userId, (array) $request->session()->get('cart', []));
        $request->session()->forget('cart');
        if ($request->session()->pull('checkout_after_login')) {
            return redirect()->route('checkout');
        }
        return redirect()->route('profile');
    }

    public function logout(Request $request)
    {
        $request->session()->forget(['user_id', 'user_name']);
        $request->session()->regenerate();
        return redirect()->route('login')->with('success', 'You have been signed out.');
    }

    public function profile(Request $request)
    {
        $userId = $request->session()->get('user_id');
        if (!$userId) {
            return redirect()->route('login');
        }
        $user = DB::table('users')->where('id', $userId)->first();
        abort_if(!$user, 404);
        if ($user->role === 'seller') {
            return redirect()->route('seller.dashboard');
        }
        return view('storefront.profile', ['user' => $user, 'categories' => $this->categories()]);
    }
}
