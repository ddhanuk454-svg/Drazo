<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SellerDashboardController extends Controller
{
    public function loginForm(Request $request)
    {
        $userId = (int) $request->session()->get('user_id', 0);
        if ($userId > 0 && DB::table('users as u')
            ->join('seller_profiles as sp', 'sp.user_id', '=', 'u.id')
            ->where('u.id', $userId)
            ->where('u.role', 'seller')
            ->where('u.status', 'active')
            ->exists()) {
            return redirect()->route('seller.dashboard');
        }
        return view('seller.login');
    }

    public function login(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);
        $seller = DB::table('users as u')
            ->join('seller_profiles as sp', 'sp.user_id', '=', 'u.id')
            ->where('u.email', strtolower(trim($validated['email'])))
            ->where('u.role', 'seller')
            ->where('u.status', 'active')
            ->select('u.id', 'u.full_name', 'u.password_hash')
            ->first();
        if (!$seller || !Hash::check($validated['password'], $seller->password_hash)) {
            return back()->withErrors(['email' => 'Seller email or password is incorrect.'])->withInput();
        }

        DB::table('users')->where('id', $seller->id)->update(['last_login_at' => now()]);
        $request->session()->regenerate();
        $request->session()->forget(['cart', 'checkout_after_login']);
        $request->session()->put(['user_id' => $seller->id, 'user_name' => $seller->full_name]);
        return redirect()->route('seller.dashboard');
    }

    public function logout(Request $request)
    {
        $request->session()->forget(['user_id', 'user_name', 'cart', 'checkout_after_login']);
        $request->session()->regenerate();
        return redirect()->route('seller.login')->with('success', 'You have signed out of Seller Studio.');
    }

    private function seller(Request $request)
    {
        return DB::table('seller_profiles as sp')
            ->join('users as u', 'u.id', '=', 'sp.user_id')
            ->where('u.id', (int) $request->session()->get('user_id'))
            ->select('u.id as user_id', 'u.full_name', 'u.email', 'u.phone', 'u.status as user_status', 'sp.*')
            ->first();
    }

    private function requireApprovedSeller($seller): void
    {
        abort_unless($seller && $seller->status === 'approved', 403, 'Your seller account must be approved before managing products and orders.');
    }

    public function application()
    {
        $categories = DB::table('categories')->where('is_active', 1)->orderBy('sort_order')->limit(8)->get();
        return view('seller.apply', compact('categories'));
    }

    public function submitApplication(Request $request)
    {
        $validated = $request->validate([
            'full_name' => 'required|string|max:120',
            'email' => 'required|email|max:190|unique:users,email',
            'phone' => 'nullable|string|max:30',
            'shop_name' => 'required|string|max:150',
            'description' => 'nullable|string|max:5000',
            'password' => 'required|string|min:8|confirmed',
        ]);
        $slug = Str::slug($validated['shop_name']);
        if ($slug === '') {
            return back()->withErrors(['shop_name' => 'Please choose a valid store name.'])->withInput();
        }
        $baseSlug = Str::limit($slug, 160, '');
        $slug = $baseSlug;
        while (DB::table('seller_profiles')->where('shop_slug', $slug)->exists()) {
            $slug = Str::limit($baseSlug, 160, '') . '-' . Str::lower(Str::random(6));
        }

        $userId = DB::transaction(function () use ($validated, $slug) {
            $userId = DB::table('users')->insertGetId([
                'full_name' => trim($validated['full_name']),
                'email' => strtolower(trim($validated['email'])),
                'phone' => isset($validated['phone']) ? trim($validated['phone']) : null,
                'password_hash' => Hash::make($validated['password']),
                'role' => 'seller',
                'status' => 'active',
            ]);
            DB::table('seller_profiles')->insert([
                'user_id' => $userId,
                'shop_name' => trim($validated['shop_name']),
                'shop_slug' => $slug,
                'description' => isset($validated['description']) ? trim($validated['description']) : null,
                'status' => 'pending',
            ]);
            return $userId;
        });

        $request->session()->regenerate();
        $request->session()->put(['user_id' => $userId, 'user_name' => trim($validated['full_name'])]);
        return redirect()->route('seller.dashboard')->with('success', 'Your seller account is ready and awaiting approval.');
    }

    public function dashboard(Request $request)
    {
        $seller = $this->seller($request);
        $sellerId = $seller->user_id;
        $productCount = DB::table('products')->where('seller_id', $sellerId)->count();
        $lowStockCount = DB::table('products')->where('seller_id', $sellerId)->where('stock_quantity', '<=', 5)->count();
        $orderCount = DB::table('seller_orders')->where('seller_id', $sellerId)->count();
        $earnings = DB::table('seller_orders')->where('seller_id', $sellerId)->sum('seller_earnings');
        $recentOrders = $this->ordersQuery($sellerId)->limit(6)->get();
        $daily = DB::table('seller_orders as so')
            ->join('orders as o', 'o.id', '=', 'so.order_id')
            ->where('so.seller_id', $sellerId)
            ->where('o.placed_at', '>=', now()->subDays(6)->startOfDay())
            ->selectRaw('DATE(o.placed_at) as day, SUM(so.seller_earnings) as earnings')
            ->groupByRaw('DATE(o.placed_at)')
            ->pluck('earnings', 'day');
        $chart = collect(range(6, 0))->map(function ($offset) use ($daily) {
            $day = now()->subDays($offset)->toDateString();
            return [
                'label' => now()->subDays($offset)->format('D'),
                'value' => (float) ($daily[$day] ?? 0),
            ];
        });
        $chartMax = max(1, (float) $chart->max('value'));
        $statusCounts = DB::table('products')
            ->where('seller_id', $sellerId)
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('seller.dashboard', compact(
            'seller', 'productCount', 'lowStockCount', 'orderCount', 'earnings',
            'recentOrders', 'chart', 'chartMax', 'statusCounts'
        ));
    }

    private function ordersQuery(int $sellerId)
    {
        return DB::table('seller_orders as so')
            ->join('orders as o', 'o.id', '=', 'so.order_id')
            ->join('users as u', 'u.id', '=', 'o.customer_id')
            ->where('so.seller_id', $sellerId)
            ->select(
                'so.id as seller_order_id', 'so.status as seller_status', 'so.subtotal as seller_subtotal',
                'so.seller_earnings', 'so.tracking_number', 'o.order_number', 'o.placed_at',
                'o.payment_status', 'u.full_name as customer_name'
            )
            ->orderByDesc('o.placed_at');
    }

    public function products(Request $request)
    {
        $seller = $this->seller($request);
        $query = DB::table('products as p')
            ->join('categories as c', 'c.id', '=', 'p.category_id')
            ->where('p.seller_id', $seller->user_id)
            ->select('p.*', 'c.name as category_name')
            ->orderByDesc('p.updated_at');
        $search = $request->query('q');
        if (is_string($search) && trim($search) !== '') {
            $query->where('p.name', 'like', '%' . trim($search) . '%');
        }
        $status = $request->query('status');
        if (is_string($status) && in_array($status, ['draft', 'pending', 'approved', 'rejected', 'archived'], true)) {
            $query->where('p.status', $status);
        }
        $products = $query->paginate(12)->withQueryString();
        return view('seller.products', compact('seller', 'products'));
    }

    public function createProduct(Request $request)
    {
        $seller = $this->seller($request);
        $this->requireApprovedSeller($seller);
        $categories = DB::table('categories')->where('is_active', 1)->orderBy('name')->get(['id', 'name']);
        return view('seller.product-form', ['seller' => $seller, 'product' => null, 'categories' => $categories]);
    }

    public function storeProduct(Request $request)
    {
        $seller = $this->seller($request);
        $this->requireApprovedSeller($seller);
        $validated = $this->validateProduct($request, $seller->user_id);
        $baseSlug = Str::slug($validated['name']) ?: 'product';
        $slug = Str::limit($baseSlug, 195, '') . '-' . Str::lower(Str::random(6));
        DB::table('products')->insert($this->productValues($validated, $seller->user_id, $slug, 'pending'));
        return redirect()->route('seller.products')->with('success', 'Product submitted for review.');
    }

    public function editProduct(Request $request, int $productId)
    {
        $seller = $this->seller($request);
        $this->requireApprovedSeller($seller);
        $product = DB::table('products')->where('seller_id', $seller->user_id)->where('id', $productId)->first();
        abort_if(!$product, 404);
        $categories = DB::table('categories')->where('is_active', 1)->orderBy('name')->get(['id', 'name']);
        return view('seller.product-form', compact('seller', 'product', 'categories'));
    }

    public function updateProduct(Request $request, int $productId)
    {
        $seller = $this->seller($request);
        $this->requireApprovedSeller($seller);
        $product = DB::table('products')->where('seller_id', $seller->user_id)->where('id', $productId)->first();
        abort_if(!$product, 404);
        $validated = $this->validateProduct($request, $seller->user_id, $productId);
        $slug = $product->slug;
        if ($product->name !== $validated['name']) {
            $slug = Str::limit(Str::slug($validated['name']) ?: 'product', 195, '') . '-' . Str::lower(Str::random(6));
        }
        DB::table('products')->where('id', $productId)->where('seller_id', $seller->user_id)->update(
            $this->productValues($validated, $seller->user_id, $slug, 'pending')
        );
        return redirect()->route('seller.products')->with('success', 'Product updated and submitted for review.');
    }

    private function validateProduct(Request $request, int $sellerId, ?int $productId = null): array
    {
        $skuRule = Rule::unique('products', 'sku')->where('seller_id', $sellerId);
        if ($productId !== null) {
            $skuRule->ignore($productId);
        }
        return $request->validate([
            'name' => 'required|string|max:180',
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where('is_active', 1)],
            'description' => 'required|string|max:20000',
            'sku' => ['nullable', 'string', 'max:80', $skuRule],
            'price' => 'required|numeric|min:0.01|max:9999999999.99',
            'compare_at_price' => 'nullable|numeric|gt:price|max:9999999999.99',
            'stock_quantity' => 'required|integer|min:0|max:1000000',
            'primary_image' => 'nullable|string|max:500',
        ]);
    }

    private function productValues(array $validated, int $sellerId, string $slug, string $status): array
    {
        return [
            'seller_id' => $sellerId,
            'category_id' => (int) $validated['category_id'],
            'name' => trim($validated['name']),
            'slug' => $slug,
            'description' => trim($validated['description']),
            'sku' => isset($validated['sku']) && trim($validated['sku']) !== '' ? trim($validated['sku']) : null,
            'price' => number_format((float) $validated['price'], 2, '.', ''),
            'compare_at_price' => isset($validated['compare_at_price']) && $validated['compare_at_price'] !== ''
                ? number_format((float) $validated['compare_at_price'], 2, '.', '')
                : null,
            'stock_quantity' => (int) $validated['stock_quantity'],
            'primary_image' => isset($validated['primary_image']) && trim($validated['primary_image']) !== ''
                ? trim($validated['primary_image'])
                : null,
            'status' => $status,
        ];
    }

    public function inventory(Request $request)
    {
        $seller = $this->seller($request);
        $products = DB::table('products')->where('seller_id', $seller->user_id)->orderBy('stock_quantity')->orderBy('name')->paginate(20);
        return view('seller.inventory', compact('seller', 'products'));
    }

    public function updateInventory(Request $request, int $productId)
    {
        $seller = $this->seller($request);
        $this->requireApprovedSeller($seller);
        $validated = $request->validate(['stock_quantity' => 'required|integer|min:0|max:1000000']);
        $productQuery = DB::table('products')
            ->where('id', $productId)
            ->where('seller_id', $seller->user_id);
        abort_unless($productQuery->exists(), 404);
        $productQuery->update(['stock_quantity' => (int) $validated['stock_quantity']]);
        return back()->with('success', 'Inventory updated.');
    }

    public function orders(Request $request)
    {
        $seller = $this->seller($request);
        $orders = $this->ordersQuery($seller->user_id)->paginate(15);
        $itemCounts = DB::table('order_items as oi')
            ->join('seller_orders as so', 'so.id', '=', 'oi.seller_order_id')
            ->where('so.seller_id', $seller->user_id)
            ->select('so.id as seller_order_id', DB::raw('SUM(oi.quantity) as quantity'))
            ->groupBy('so.id')
            ->pluck('quantity', 'seller_order_id');
        return view('seller.orders', compact('seller', 'orders', 'itemCounts'));
    }

    public function updateOrder(Request $request, int $sellerOrderId)
    {
        $seller = $this->seller($request);
        $this->requireApprovedSeller($seller);
        $validated = $request->validate([
            'status' => ['required', Rule::in(['confirmed', 'processing', 'shipped', 'delivered'])],
            'tracking_number' => 'nullable|string|max:100',
        ]);
        $next = [
            'pending' => 'confirmed',
            'confirmed' => 'processing',
            'processing' => 'shipped',
            'shipped' => 'delivered',
        ];
        DB::transaction(function () use ($sellerOrderId, $seller, $validated, $next) {
            $order = DB::table('seller_orders')
                ->where('id', $sellerOrderId)
                ->where('seller_id', $seller->user_id)
                ->lockForUpdate()
                ->first();
            abort_if(!$order, 404);
            abort_unless(($next[$order->status] ?? null) === $validated['status'], 422, 'This order status transition is not allowed.');
            $changes = ['status' => $validated['status']];
            if ($validated['status'] === 'shipped') {
                $changes['tracking_number'] = isset($validated['tracking_number']) ? trim($validated['tracking_number']) : null;
                $changes['shipped_at'] = now();
            } elseif ($validated['status'] === 'delivered') {
                $changes['delivered_at'] = now();
            }
            DB::table('seller_orders')->where('id', $sellerOrderId)->update($changes);
        });
        return back()->with('success', 'Order status updated.');
    }

    public function customers(Request $request)
    {
        $seller = $this->seller($request);
        $customers = DB::table('orders as o')
            ->join('seller_orders as so', 'so.order_id', '=', 'o.id')
            ->join('users as u', 'u.id', '=', 'o.customer_id')
            ->where('so.seller_id', $seller->user_id)
            ->select(
                'u.id', 'u.full_name', 'u.email', 'u.phone',
                DB::raw('COUNT(DISTINCT o.id) as order_count'),
                DB::raw('SUM(so.subtotal) as spend'),
                DB::raw('MAX(o.placed_at) as last_order')
            )
            ->groupBy('u.id', 'u.full_name', 'u.email', 'u.phone')
            ->orderByDesc('last_order')
            ->paginate(15);
        return view('seller.customers', compact('seller', 'customers'));
    }

    public function earnings(Request $request)
    {
        $seller = $this->seller($request);
        $summary = DB::table('seller_orders')
            ->where('seller_id', $seller->user_id)
            ->selectRaw('COALESCE(SUM(subtotal), 0) as gross, COALESCE(SUM(commission_amount), 0) as commission, COALESCE(SUM(seller_earnings), 0) as net')
            ->first();
        $payments = $this->ordersQuery($seller->user_id)
            ->addSelect('so.subtotal', 'so.commission_amount', 'so.seller_earnings', 'so.status as order_status')
            ->paginate(15);
        return view('seller.earnings', compact('seller', 'summary', 'payments'));
    }

    public function commission(Request $request)
    {
        $seller = $this->seller($request);
        $summary = DB::table('seller_orders')
            ->where('seller_id', $seller->user_id)
            ->selectRaw('COALESCE(SUM(subtotal), 0) as gross, COALESCE(SUM(commission_amount), 0) as commission, COALESCE(SUM(seller_earnings), 0) as net')
            ->first();
        $orders = $this->ordersQuery($seller->user_id)
            ->addSelect('so.commission_rate', 'so.commission_amount')
            ->paginate(15);
        return view('seller.commission', compact('seller', 'summary', 'orders'));
    }

    public function reviews(Request $request)
    {
        $seller = $this->seller($request);
        $reviews = DB::table('reviews as r')
            ->join('products as p', 'p.id', '=', 'r.product_id')
            ->join('users as u', 'u.id', '=', 'r.customer_id')
            ->where('p.seller_id', $seller->user_id)
            ->select('r.*', 'p.name as product_name', 'u.full_name as customer_name')
            ->orderByDesc('r.created_at')
            ->paginate(15);
        $averageRating = DB::table('reviews as r')
            ->join('products as p', 'p.id', '=', 'r.product_id')
            ->where('p.seller_id', $seller->user_id)
            ->where('r.status', 'published')
            ->avg('r.rating');
        return view('seller.reviews', compact('seller', 'reviews', 'averageRating'));
    }

    public function settings(Request $request)
    {
        return view('seller.settings', ['seller' => $this->seller($request)]);
    }

    public function updateSettings(Request $request)
    {
        $seller = $this->seller($request);
        $validated = $request->validate([
            'shop_name' => 'required|string|max:150',
            'description' => 'nullable|string|max:5000',
            'logo_path' => 'nullable|string|max:500',
        ]);
        DB::table('seller_profiles')->where('user_id', $seller->user_id)->update([
            'shop_name' => trim($validated['shop_name']),
            'description' => isset($validated['description']) ? trim($validated['description']) : null,
            'logo_path' => isset($validated['logo_path']) ? trim($validated['logo_path']) : null,
        ]);
        return back()->with('success', 'Store settings saved.');
    }

    public function profile(Request $request)
    {
        return view('seller.profile', ['seller' => $this->seller($request)]);
    }

    public function updateProfile(Request $request)
    {
        $seller = $this->seller($request);
        $validated = $request->validate([
            'full_name' => 'required|string|max:120',
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($seller->user_id)],
            'phone' => 'nullable|string|max:30',
        ]);
        DB::table('users')->where('id', $seller->user_id)->update([
            'full_name' => trim($validated['full_name']),
            'email' => strtolower(trim($validated['email'])),
            'phone' => isset($validated['phone']) ? trim($validated['phone']) : null,
        ]);
        $request->session()->put('user_name', trim($validated['full_name']));
        return back()->with('success', 'Profile updated.');
    }
}
