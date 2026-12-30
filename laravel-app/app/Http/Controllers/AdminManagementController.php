<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminManagementController extends Controller
{
    public function users(Request $request)
    {
        $query = DB::table('users')->orderByDesc('created_at');
        if ($request->filled('q')) {
            $term = trim((string) $request->query('q'));
            $query->where(fn ($builder) => $builder->where('full_name', 'like', '%' . $term . '%')
                ->orWhere('email', 'like', '%' . $term . '%'));
        }
        if ($request->filled('role') && in_array($request->query('role'), ['customer', 'seller', 'admin'], true)) {
            $query->where('role', $request->query('role'));
        }
        if ($request->filled('status') && in_array($request->query('status'), ['active', 'suspended', 'pending'], true)) {
            $query->where('status', $request->query('status'));
        }

        return view('admin.module-list', [
            'title' => 'User management',
            'sectionTitle' => 'Users',
            'description' => 'Manage customer, seller and administrator accounts.',
            'columns' => ['Name', 'Email', 'Role', 'Status', 'Joined'],
            'records' => $query->paginate(20)->withQueryString()->through(fn ($user) => [
                'id' => $user->id,
                'cells' => [
                    $user->full_name,
                    $user->email,
                    ucfirst($user->role),
                    ucfirst($user->status),
                    \Illuminate\Support\Carbon::parse($user->created_at)->format('M j, Y'),
                ],
                'detail_url' => route('admin.users.show', $user->id),
                'edit_url' => $user->role !== 'admin' ? route('admin.users.edit', $user->id) : null,
                'status_url' => $user->role !== 'admin' ? route('admin.users.status', $user->id) : null,
                'status_action' => $user->status === 'active' ? 'Suspend' : 'Activate',
                'status_value' => $user->status === 'active' ? 'suspended' : 'active',
                'delete_url' => $user->role !== 'admin' ? route('admin.users.destroy', $user->id) : null,
                'can_delete' => $user->role !== 'admin' && (int) $user->id !== (int) $request->session()->get('user_id'),
            ]),
            'createUrl' => route('admin.users.create'),
            'filters' => [
                'search' => true,
                'role' => ['customer' => 'Customer', 'seller' => 'Seller', 'admin' => 'Admin'],
                'status' => ['active' => 'Active', 'suspended' => 'Suspended', 'pending' => 'Pending'],
            ],
        ]);
    }

    public function createUser()
    {
        return view('admin.form', [
            'title' => 'Add user',
            'sectionTitle' => 'Users',
            'description' => 'Create a customer or administrator account.',
            'action' => route('admin.users.store'),
            'httpMethod' => 'POST',
            'submitLabel' => 'Create user',
            'fields' => [
                ['name' => 'full_name', 'label' => 'Full name', 'required' => true, 'value' => old('full_name')],
                ['name' => 'email', 'label' => 'Email address', 'type' => 'email', 'required' => true, 'value' => old('email')],
                ['name' => 'password', 'label' => 'Temporary password', 'type' => 'password', 'required' => true],
            ],
        ]);
    }

    public function storeUser(Request $request)
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'password' => ['required', 'string', 'min:12', 'max:72'],
        ]);
        $now = now();
        $userId = DB::table('users')->insertGetId([
            'full_name' => trim($validated['full_name']),
            'email' => strtolower(trim($validated['email'])),
            'password_hash' => Hash::make($validated['password']),
            'role' => 'customer',
            'status' => 'active',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->log($request, 'user.created', 'Created customer account ' . $validated['email']);

        return redirect()->route('admin.users')->with('success', 'User account created.');
    }

    public function editUser(int $userId)
    {
        $user = DB::table('users')->where('id', $userId)->first();
        abort_if(! $user, 404);
        abort_if($user->role === 'admin', 403, 'Manage administrator accounts from Roles & permissions.');
        $fields = [
            ['name' => 'full_name', 'label' => 'Full name', 'required' => true, 'value' => old('full_name', $user->full_name)],
            ['name' => 'email', 'label' => 'Email address', 'type' => 'email', 'required' => true, 'value' => old('email', $user->email)],
            ['name' => 'status', 'label' => 'Account status', 'type' => 'select', 'required' => true, 'value' => old('status', $user->status), 'options' => ['active' => 'Active', 'suspended' => 'Suspended', 'pending' => 'Pending']],
        ];

        return view('admin.form', [
            'title' => 'Edit user',
            'sectionTitle' => 'Users',
            'description' => 'Update account details for ' . $user->full_name . '.',
            'action' => route('admin.users.update', $userId),
            'httpMethod' => 'PUT',
            'submitLabel' => 'Save changes',
            'fields' => $fields,
        ]);
    }

    public function updateUser(Request $request, int $userId)
    {
        $user = DB::table('users')->where('id', $userId)->first();
        abort_if(! $user, 404);
        abort_if($user->role === 'admin', 403, 'Manage administrator accounts from Roles & permissions.');
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($userId)],
            'status' => ['required', Rule::in(['active', 'suspended', 'pending'])],
        ]);
        $this->guardLastActiveAdmin($user, $validated['status']);
        DB::table('users')->where('id', $userId)->update([
            'full_name' => trim($validated['full_name']),
            'email' => strtolower(trim($validated['email'])),
            'status' => $validated['status'],
            'updated_at' => now(),
        ]);
        $this->log($request, 'user.updated', 'Updated account ' . $validated['email']);

        return redirect()->route('admin.users')->with('success', 'User account updated.');
    }

    public function userStatus(Request $request, int $userId)
    {
        $user = DB::table('users')->where('id', $userId)->first();
        abort_if(! $user, 404);
        abort_if($user->role === 'admin', 403, 'Manage administrator accounts from Roles & permissions.');
        $validated = $request->validate(['status' => ['required', Rule::in(['active', 'suspended'])]]);
        $this->guardLastActiveAdmin($user, $validated['status']);
        DB::table('users')->where('id', $userId)->update(['status' => $validated['status'], 'updated_at' => now()]);
        $this->log($request, 'user.status', 'Set ' . $user->email . ' to ' . $validated['status']);

        return back()->with('success', 'Account status updated.');
    }

    public function deleteUser(Request $request, int $userId)
    {
        $user = DB::table('users')->where('id', $userId)->first();
        abort_if(! $user, 404);
        abort_if($user->role === 'admin', 403, 'Manage administrator accounts from Roles & permissions.');
        abort_if((int) $userId === (int) $request->session()->get('user_id'), 422, 'You cannot delete your own account.');
        $this->guardLastActiveAdmin($user, 'suspended');
        if (DB::table('orders')->where('customer_id', $userId)->exists()
            || DB::table('seller_profiles')->where('user_id', $userId)->exists()) {
            return back()->withErrors(['delete' => 'This account has order or seller records. Suspend it instead to preserve its history.']);
        }

        DB::table('users')->where('id', $userId)->delete();
        $this->log($request, 'user.deleted', 'Deleted unused account ' . $user->email);

        return redirect()->route('admin.users')->with('success', 'Unused account deleted.');
    }

    public function userDetails(int $userId)
    {
        $user = DB::table('users')->where('id', $userId)->first();
        abort_if(! $user, 404);
        $orders = DB::table('orders')
            ->where('customer_id', $userId)
            ->orderByDesc('placed_at')
            ->limit(30)
            ->get(['order_number', 'status', 'payment_status', 'grand_total', 'placed_at']);

        return view('admin.user-details', compact('user', 'orders'));
    }

    public function sellers(Request $request)
    {
        $query = DB::table('seller_profiles as sp')
            ->join('users as u', 'u.id', '=', 'sp.user_id')
            ->select('sp.user_id', 'sp.shop_name', 'sp.status as seller_status', 'sp.commission_rate', 'sp.created_at', 'u.full_name', 'u.email', 'u.status as user_status')
            ->orderByDesc('sp.created_at');
        if ($request->filled('q')) {
            $term = trim((string) $request->query('q'));
            $query->where(fn ($builder) => $builder->where('sp.shop_name', 'like', '%' . $term . '%')
                ->orWhere('u.full_name', 'like', '%' . $term . '%')
                ->orWhere('u.email', 'like', '%' . $term . '%'));
        }
        if ($request->filled('status') && in_array($request->query('status'), ['pending', 'approved', 'rejected', 'suspended'], true)) {
            $query->where('sp.status', $request->query('status'));
        }

        return view('admin.module-list', [
            'title' => 'Seller management',
            'sectionTitle' => 'Sellers',
            'description' => 'Review applications, seller status and marketplace commission.',
            'columns' => ['Shop', 'Owner', 'Email', 'Status', 'Commission', 'Applied'],
            'records' => $query->paginate(20)->withQueryString()->through(fn ($seller) => [
                'id' => $seller->user_id,
                'cells' => [
                    $seller->shop_name,
                    $seller->full_name,
                    $seller->email,
                    ucfirst($seller->seller_status),
                    number_format((float) $seller->commission_rate, 2) . '%',
                    \Illuminate\Support\Carbon::parse($seller->created_at)->format('M j, Y'),
                ],
                'detail_url' => route('admin.sellers.show', $seller->user_id),
                'status_url' => route('admin.sellers.status', $seller->user_id),
                'status_action' => $seller->seller_status === 'approved' ? 'Suspend' : 'Approve',
                'status_value' => $seller->seller_status === 'approved' ? 'suspended' : 'approved',
            ]),
            'createUrl' => route('admin.sellers.create'),
            'filters' => [
                'search' => true,
                'status' => ['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'suspended' => 'Suspended'],
            ],
        ]);
    }

    public function createSeller()
    {
        return view('admin.form', [
            'title' => 'Add seller',
            'sectionTitle' => 'Sellers',
            'description' => 'Create a seller login and a seller profile.',
            'action' => route('admin.sellers.store'),
            'httpMethod' => 'POST',
            'submitLabel' => 'Create seller',
            'fields' => [
                ['name' => 'full_name', 'label' => 'Seller full name', 'required' => true],
                ['name' => 'email', 'label' => 'Email address', 'type' => 'email', 'required' => true],
                ['name' => 'shop_name', 'label' => 'Shop name', 'required' => true],
                ['name' => 'password', 'label' => 'Temporary password (minimum 12 characters)', 'type' => 'password', 'required' => true],
                ['name' => 'commission_rate', 'label' => 'Commission rate (%)', 'type' => 'number', 'step' => '0.01', 'value' => '10', 'required' => true],
            ],
        ]);
    }

    public function storeSeller(Request $request)
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'shop_name' => ['required', 'string', 'max:150'],
            'password' => ['required', 'string', 'min:12', 'max:72'],
            'commission_rate' => ['required', 'numeric', 'between:0,100'],
        ]);
        $baseSlug = Str::slug($validated['shop_name']) ?: 'seller';
        $slug = Str::limit($baseSlug, 160, '') . '-' . Str::lower(Str::random(6));
        $now = now();

        DB::transaction(function () use ($validated, $slug, $now): void {
            $userId = DB::table('users')->insertGetId([
                'full_name' => trim($validated['full_name']),
                'email' => strtolower(trim($validated['email'])),
                'password_hash' => Hash::make($validated['password']),
                'role' => 'seller',
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            DB::table('seller_profiles')->insert([
                'user_id' => $userId,
                'shop_name' => trim($validated['shop_name']),
                'shop_slug' => $slug,
                'status' => 'approved',
                'commission_rate' => $validated['commission_rate'],
                'reviewed_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        });

        $this->log($request, 'seller.created', 'Created seller ' . $validated['shop_name']);

        return redirect()->route('admin.sellers')->with('success', 'Seller account created and approved.');
    }

    public function sellerDetails(int $sellerId)
    {
        $seller = DB::table('seller_profiles as sp')
            ->join('users as u', 'u.id', '=', 'sp.user_id')
            ->where('sp.user_id', $sellerId)
            ->first(['sp.*', 'u.full_name', 'u.email', 'u.phone', 'u.status as user_status']);
        abort_if(! $seller, 404);
        $stats = [
            'products' => DB::table('products')->where('seller_id', $sellerId)->count(),
            'orders' => DB::table('seller_orders')->where('seller_id', $sellerId)->count(),
            'earnings' => DB::table('seller_orders')->where('seller_id', $sellerId)->sum('seller_earnings'),
        ];
        $recentOrders = DB::table('seller_orders as so')
            ->join('orders as o', 'o.id', '=', 'so.order_id')
            ->where('so.seller_id', $sellerId)
            ->orderByDesc('o.placed_at')
            ->limit(10)
            ->get(['o.order_number', 'so.status', 'so.subtotal', 'o.placed_at']);

        return view('admin.seller-details', compact('seller', 'stats', 'recentOrders'));
    }

    public function updateSellerStatus(Request $request, int $sellerId)
    {
        $seller = DB::table('seller_profiles')->where('user_id', $sellerId)->first();
        abort_if(! $seller, 404);
        $validated = $request->validate([
            'status' => ['required', Rule::in(['pending', 'approved', 'rejected', 'suspended'])],
        ]);
        $now = now();
        DB::table('seller_profiles')->where('user_id', $sellerId)->update([
            'status' => $validated['status'],
            'reviewed_by' => $request->session()->get('user_id'),
            'reviewed_at' => $now,
            'updated_at' => $now,
        ]);
        if ($validated['status'] === 'approved' || $validated['status'] === 'pending') {
            DB::table('users')->where('id', $sellerId)->update(['status' => 'active', 'updated_at' => $now]);
        } elseif ($validated['status'] === 'suspended') {
            DB::table('users')->where('id', $sellerId)->update(['status' => 'suspended', 'updated_at' => $now]);
        }
        $this->log($request, 'seller.status', 'Set seller #' . $sellerId . ' to ' . $validated['status']);

        return back()->with('success', 'Seller status updated.');
    }

    public function updateSellerCommission(Request $request, int $sellerId)
    {
        abort_unless(DB::table('seller_profiles')->where('user_id', $sellerId)->exists(), 404);
        $validated = $request->validate(['commission_rate' => ['required', 'numeric', 'between:0,100']]);
        DB::table('seller_profiles')->where('user_id', $sellerId)->update([
            'commission_rate' => $validated['commission_rate'],
            'updated_at' => now(),
        ]);
        $this->log($request, 'seller.commission', 'Updated commission for seller #' . $sellerId);

        return back()->with('success', 'Seller commission updated.');
    }

    public function products(Request $request)
    {
        $query = DB::table('products as p')
            ->join('categories as c', 'c.id', '=', 'p.category_id')
            ->join('seller_profiles as sp', 'sp.user_id', '=', 'p.seller_id')
            ->select('p.id', 'p.name', 'p.price', 'p.stock_quantity', 'p.status', 'p.is_featured', 'c.name as category_name', 'sp.shop_name')
            ->orderByDesc('p.updated_at');
        if ($request->filled('q')) {
            $term = trim((string) $request->query('q'));
            $query->where('p.name', 'like', '%' . $term . '%');
        }
        if ($request->filled('status') && in_array($request->query('status'), ['draft', 'pending', 'approved', 'rejected', 'archived'], true)) {
            $query->where('p.status', $request->query('status'));
        }

        return view('admin.module-list', [
            'title' => 'Product management',
            'sectionTitle' => 'Products',
            'description' => 'Review submissions, stock, featured products and catalogue status.',
            'columns' => ['Product', 'Category', 'Seller', 'Price', 'Stock', 'Status', 'Featured'],
            'records' => $query->paginate(20)->withQueryString()->through(fn ($product) => [
                'id' => $product->id,
                'cells' => [
                    $product->name,
                    $product->category_name,
                    $product->shop_name,
                    '₹' . number_format((float) $product->price, 2),
                    number_format((int) $product->stock_quantity),
                    ucfirst($product->status),
                    $product->is_featured ? 'Yes' : 'No',
                ],
                'edit_url' => route('admin.products.edit', $product->id),
                'status_url' => route('admin.products.status', $product->id),
                'status_action' => $product->status === 'approved' ? 'Archive' : 'Approve',
                'status_value' => $product->status === 'approved' ? 'archived' : 'approved',
                'secondary_url' => route('admin.products.feature', $product->id),
                'secondary_action' => $product->is_featured ? 'Unfeature' : 'Feature',
                'secondary_value' => $product->is_featured ? '0' : '1',
                'secondary_field' => 'is_featured',
                'delete_url' => route('admin.products.destroy', $product->id),
            ]),
            'createUrl' => route('admin.products.create'),
            'filters' => [
                'search' => true,
                'status' => ['draft' => 'Draft', 'pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'archived' => 'Archived'],
            ],
        ]);
    }

    public function createProduct()
    {
        $categories = DB::table('categories')->where('is_active', 1)->orderBy('name')->pluck('name', 'id')->all();
        $sellers = DB::table('seller_profiles')->where('status', 'approved')->orderBy('shop_name')->pluck('shop_name', 'user_id')->all();

        return view('admin.form', [
            'title' => 'Add product',
            'sectionTitle' => 'Products',
            'description' => 'Add a product to an approved seller catalogue.',
            'action' => route('admin.products.store'),
            'httpMethod' => 'POST',
            'submitLabel' => 'Create product',
            'fields' => [
                ['name' => 'name', 'label' => 'Product name', 'required' => true, 'value' => old('name')],
                ['name' => 'seller_id', 'label' => 'Seller', 'type' => 'select', 'required' => true, 'value' => old('seller_id'), 'options' => $sellers],
                ['name' => 'category_id', 'label' => 'Category', 'type' => 'select', 'required' => true, 'value' => old('category_id'), 'options' => $categories],
                ['name' => 'description', 'label' => 'Description', 'type' => 'textarea', 'required' => true, 'value' => old('description')],
                ['name' => 'price', 'label' => 'Price (₹)', 'type' => 'number', 'step' => '0.01', 'required' => true, 'value' => old('price')],
                ['name' => 'compare_at_price', 'label' => 'Compare-at price (₹)', 'type' => 'number', 'step' => '0.01', 'value' => old('compare_at_price')],
                ['name' => 'stock_quantity', 'label' => 'Stock quantity', 'type' => 'number', 'required' => true, 'value' => old('stock_quantity', '0')],
                ['name' => 'sku', 'label' => 'SKU', 'value' => old('sku')],
                ['name' => 'primary_image', 'label' => 'Image URL', 'value' => old('primary_image')],
            ],
        ]);
    }

    public function storeProduct(Request $request)
    {
        $validated = $request->validate($this->productRules());
        abort_unless(DB::table('seller_profiles')->where('user_id', $validated['seller_id'])->where('status', 'approved')->exists(), 422, 'Choose an approved seller.');
        $slug = $this->uniqueProductSlug($validated['name']);
        $now = now();
        DB::table('products')->insert([
            'seller_id' => $validated['seller_id'],
            'category_id' => $validated['category_id'],
            'name' => trim($validated['name']),
            'slug' => $slug,
            'description' => trim($validated['description']),
            'sku' => $validated['sku'] ?: null,
            'price' => $validated['price'],
            'compare_at_price' => $validated['compare_at_price'] ?: null,
            'stock_quantity' => $validated['stock_quantity'],
            'primary_image' => $validated['primary_image'] ?: null,
            'status' => 'pending',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $this->log($request, 'product.created', 'Created product ' . $validated['name']);

        return redirect()->route('admin.products')->with('success', 'Product added and sent for review.');
    }

    public function editProduct(int $productId)
    {
        $product = DB::table('products')->where('id', $productId)->first();
        abort_if(! $product, 404);
        $categories = DB::table('categories')->orderBy('name')->pluck('name', 'id')->all();
        $sellers = DB::table('seller_profiles')->orderBy('shop_name')->pluck('shop_name', 'user_id')->all();

        return view('admin.form', [
            'title' => 'Edit product',
            'sectionTitle' => 'Products',
            'description' => 'Update catalogue information and inventory.',
            'action' => route('admin.products.update', $productId),
            'httpMethod' => 'PUT',
            'submitLabel' => 'Save product',
            'fields' => [
                ['name' => 'name', 'label' => 'Product name', 'required' => true, 'value' => old('name', $product->name)],
                ['name' => 'seller_id', 'label' => 'Seller', 'type' => 'select', 'required' => true, 'value' => old('seller_id', $product->seller_id), 'options' => $sellers],
                ['name' => 'category_id', 'label' => 'Category', 'type' => 'select', 'required' => true, 'value' => old('category_id', $product->category_id), 'options' => $categories],
                ['name' => 'description', 'label' => 'Description', 'type' => 'textarea', 'required' => true, 'value' => old('description', $product->description)],
                ['name' => 'price', 'label' => 'Price (₹)', 'type' => 'number', 'step' => '0.01', 'required' => true, 'value' => old('price', $product->price)],
                ['name' => 'compare_at_price', 'label' => 'Compare-at price (₹)', 'type' => 'number', 'step' => '0.01', 'value' => old('compare_at_price', $product->compare_at_price)],
                ['name' => 'stock_quantity', 'label' => 'Stock quantity', 'type' => 'number', 'required' => true, 'value' => old('stock_quantity', $product->stock_quantity)],
                ['name' => 'sku', 'label' => 'SKU', 'value' => old('sku', $product->sku)],
                ['name' => 'primary_image', 'label' => 'Image URL', 'value' => old('primary_image', $product->primary_image)],
            ],
        ]);
    }

    public function updateProduct(Request $request, int $productId)
    {
        $product = DB::table('products')->where('id', $productId)->first();
        abort_if(! $product, 404);
        $validated = $request->validate($this->productRules($productId));
        abort_unless(DB::table('seller_profiles')->where('user_id', $validated['seller_id'])->exists(), 422, 'Choose a valid seller.');
        $slug = $product->name === $validated['name'] ? $product->slug : $this->uniqueProductSlug($validated['name']);
        DB::table('products')->where('id', $productId)->update([
            'seller_id' => $validated['seller_id'],
            'category_id' => $validated['category_id'],
            'name' => trim($validated['name']),
            'slug' => $slug,
            'description' => trim($validated['description']),
            'sku' => $validated['sku'] ?: null,
            'price' => $validated['price'],
            'compare_at_price' => $validated['compare_at_price'] ?: null,
            'stock_quantity' => $validated['stock_quantity'],
            'primary_image' => $validated['primary_image'] ?: null,
            'updated_at' => now(),
        ]);
        $this->log($request, 'product.updated', 'Updated product ' . $validated['name']);

        return redirect()->route('admin.products')->with('success', 'Product updated.');
    }

    public function productStatus(Request $request, int $productId)
    {
        $product = DB::table('products')->where('id', $productId)->first();
        abort_if(! $product, 404);
        $validated = $request->validate(['status' => ['required', Rule::in(['pending', 'approved', 'rejected', 'archived'])]]);
        $updates = ['status' => $validated['status'], 'updated_at' => now()];
        if ($validated['status'] === 'approved') {
            $updates['approved_by'] = $request->session()->get('user_id');
            $updates['approved_at'] = now();
        }
        DB::table('products')->where('id', $productId)->update($updates);
        $this->log($request, 'product.status', 'Set product "' . $product->name . '" to ' . $validated['status']);

        return back()->with('success', 'Product status updated.');
    }

    public function productFeature(Request $request, int $productId)
    {
        $product = DB::table('products')->where('id', $productId)->first();
        abort_if(! $product, 404);
        $validated = $request->validate(['is_featured' => ['required', 'boolean']]);
        DB::table('products')->where('id', $productId)->update([
            'is_featured' => $validated['is_featured'],
            'updated_at' => now(),
        ]);
        $this->log($request, 'product.feature', ($validated['is_featured'] ? 'Featured ' : 'Unfeatured ') . $product->name);

        return back()->with('success', 'Featured product setting updated.');
    }

    public function deleteProduct(Request $request, int $productId)
    {
        $product = DB::table('products')->where('id', $productId)->first();
        abort_if(! $product, 404);
        if ((int) $product->sales_count > 0 || DB::table('order_items')->where('product_id', $productId)->exists()) {
            DB::table('products')->where('id', $productId)->update(['status' => 'archived', 'updated_at' => now()]);
            $message = 'Product has order history and was archived instead of deleted.';
        } else {
            DB::table('products')->where('id', $productId)->delete();
            $message = 'Unused product deleted.';
        }
        $this->log($request, 'product.deleted', 'Removed product ' . $product->name);

        return back()->with('success', $message);
    }

    public function categories()
    {
        $query = DB::table('categories as c')
            ->leftJoin('categories as parent', 'parent.id', '=', 'c.parent_id')
            ->select('c.*', 'parent.name as parent_name')
            ->orderBy('c.sort_order')
            ->orderBy('c.name');

        return view('admin.module-list', [
            'title' => 'Category management',
            'sectionTitle' => 'Categories',
            'description' => 'Create and maintain categories, subcategories and category images.',
            'columns' => ['Category', 'Parent', 'Slug', 'Sort order', 'Status'],
            'records' => $query->paginate(30)->through(fn ($category) => [
                'id' => $category->id,
                'cells' => [
                    $category->name,
                    $category->parent_name ?: '—',
                    $category->slug,
                    (string) $category->sort_order,
                    $category->is_active ? 'Active' : 'Hidden',
                ],
                'edit_url' => route('admin.categories.edit', $category->id),
                'delete_url' => route('admin.categories.destroy', $category->id),
            ]),
            'createUrl' => route('admin.categories.create'),
            'filters' => [],
        ]);
    }

    public function createCategory()
    {
        return $this->categoryForm(null);
    }

    public function storeCategory(Request $request)
    {
        $validated = $request->validate($this->categoryRules());
        $slug = Str::slug($validated['name']) ?: 'category';
        abort_if(DB::table('categories')->where('slug', $slug)->exists(), 422, 'A category with this name already exists.');
        DB::table('categories')->insert([
            'parent_id' => $validated['parent_id'] ?: null,
            'name' => trim($validated['name']),
            'slug' => $slug,
            'description' => $validated['description'] ?: null,
            'image_path' => $validated['image_path'] ?: null,
            'sort_order' => $validated['sort_order'],
            'is_active' => $request->boolean('is_active'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->log($request, 'category.created', 'Created category ' . $validated['name']);

        return redirect()->route('admin.categories')->with('success', 'Category created.');
    }

    public function editCategory(int $categoryId)
    {
        $category = DB::table('categories')->where('id', $categoryId)->first();
        abort_if(! $category, 404);

        return $this->categoryForm($category);
    }

    public function updateCategory(Request $request, int $categoryId)
    {
        $category = DB::table('categories')->where('id', $categoryId)->first();
        abort_if(! $category, 404);
        $validated = $request->validate($this->categoryRules($categoryId));
        $slug = Str::slug($validated['name']) ?: 'category';
        abort_if(DB::table('categories')->where('slug', $slug)->where('id', '!=', $categoryId)->exists(), 422, 'A category with this name already exists.');
        abort_if((int) ($validated['parent_id'] ?? 0) === $categoryId, 422, 'A category cannot be its own parent.');
        DB::table('categories')->where('id', $categoryId)->update([
            'parent_id' => $validated['parent_id'] ?: null,
            'name' => trim($validated['name']),
            'slug' => $slug,
            'description' => $validated['description'] ?: null,
            'image_path' => $validated['image_path'] ?: null,
            'sort_order' => $validated['sort_order'],
            'is_active' => $request->boolean('is_active'),
            'updated_at' => now(),
        ]);
        $this->log($request, 'category.updated', 'Updated category ' . $validated['name']);

        return redirect()->route('admin.categories')->with('success', 'Category updated.');
    }

    public function deleteCategory(Request $request, int $categoryId)
    {
        $category = DB::table('categories')->where('id', $categoryId)->first();
        abort_if(! $category, 404);
        $inUse = DB::table('products')->where('category_id', $categoryId)->exists()
            || DB::table('categories')->where('parent_id', $categoryId)->exists();
        if ($inUse) {
            DB::table('categories')->where('id', $categoryId)->update(['is_active' => 0, 'updated_at' => now()]);
            $message = 'Category is in use, so it was hidden instead of deleted.';
        } else {
            DB::table('categories')->where('id', $categoryId)->delete();
            $message = 'Unused category deleted.';
        }
        $this->log($request, 'category.deleted', 'Removed category ' . $category->name);

        return back()->with('success', $message);
    }

    public function orders(Request $request)
    {
        $query = DB::table('orders as o')
            ->join('users as u', 'u.id', '=', 'o.customer_id')
            ->select('o.id', 'o.order_number', 'o.status', 'o.payment_status', 'o.grand_total', 'o.placed_at', 'u.full_name as customer_name')
            ->orderByDesc('o.placed_at');
        if ($request->filled('q')) {
            $term = trim((string) $request->query('q'));
            $query->where(fn ($builder) => $builder->where('o.order_number', 'like', '%' . $term . '%')->orWhere('u.full_name', 'like', '%' . $term . '%'));
        }
        if ($request->filled('status') && in_array($request->query('status'), ['pending', 'confirmed', 'processing', 'shipped', 'delivered', 'cancelled', 'refunded'], true)) {
            $query->where('o.status', $request->query('status'));
        }

        return view('admin.module-list', [
            'title' => 'Order management',
            'sectionTitle' => 'Orders',
            'description' => 'Track and update marketplace order status.',
            'columns' => ['Order', 'Customer', 'Placed', 'Total', 'Payment', 'Status'],
            'records' => $query->paginate(20)->withQueryString()->through(fn ($order) => [
                'id' => $order->id,
                'cells' => [
                    '#' . $order->order_number,
                    $order->customer_name,
                    \Illuminate\Support\Carbon::parse($order->placed_at)->format('M j, Y'),
                    '₹' . number_format((float) $order->grand_total, 2),
                    ucfirst(str_replace('_', ' ', $order->payment_status)),
                    ucfirst($order->status),
                ],
                'status_url' => route('admin.orders.status', $order->id),
                'status_options' => $this->allowedOrderStatuses($order->status),
            ]),
            'filters' => [
                'search' => true,
                'status' => ['pending' => 'Pending', 'confirmed' => 'Confirmed', 'processing' => 'Processing', 'shipped' => 'Shipped', 'delivered' => 'Delivered', 'cancelled' => 'Cancelled', 'refunded' => 'Refunded'],
            ],
        ]);
    }

    public function updateOrderStatus(Request $request, int $orderId)
    {
        $order = DB::table('orders')->where('id', $orderId)->first();
        abort_if(! $order, 404);
        $allowed = $this->allowedOrderStatuses($order->status);
        $validated = $request->validate(['status' => ['required', Rule::in(array_keys($allowed))]]);
        DB::transaction(function () use ($orderId, $order, $validated): void {
            DB::table('orders')->where('id', $orderId)->update(['status' => $validated['status'], 'updated_at' => now()]);
            DB::table('seller_orders')->where('order_id', $orderId)->update(['status' => $validated['status'], 'updated_at' => now()]);
        });
        $this->log($request, 'order.status', 'Order ' . $order->order_number . ' changed to ' . $validated['status']);

        return back()->with('success', 'Order status updated.');
    }

    public function payments(Request $request)
    {
        $query = DB::table('payments as p')
            ->join('orders as o', 'o.id', '=', 'p.order_id')
            ->select('p.id', 'p.method', 'p.amount', 'p.status', 'p.provider', 'p.transaction_reference', 'p.created_at', 'o.order_number')
            ->orderByDesc('p.created_at');
        if ($request->filled('status') && in_array($request->query('status'), ['pending', 'authorized', 'paid', 'failed', 'refund_pending', 'partially_refunded', 'refunded'], true)) {
            $query->where('p.status', $request->query('status'));
        }

        return view('admin.module-list', [
            'title' => 'Payment management',
            'sectionTitle' => 'Payments',
            'description' => 'Review recorded COD and payment gateway transactions. No payment is processed from this report.',
            'columns' => ['Order', 'Method', 'Provider', 'Reference', 'Amount', 'Status', 'Recorded'],
            'records' => $query->paginate(25)->withQueryString()->through(fn ($payment) => [
                'id' => $payment->id,
                'cells' => [
                    '#' . $payment->order_number,
                    strtoupper($payment->method),
                    $payment->provider ?: '—',
                    $payment->transaction_reference ?: '—',
                    '₹' . number_format((float) $payment->amount, 2),
                    ucfirst(str_replace('_', ' ', $payment->status)),
                    \Illuminate\Support\Carbon::parse($payment->created_at)->format('M j, Y'),
                ],
            ]),
            'filters' => [
                'status' => ['pending' => 'Pending', 'authorized' => 'Authorized', 'paid' => 'Paid', 'failed' => 'Failed', 'refund_pending' => 'Refund pending', 'partially_refunded' => 'Partially refunded', 'refunded' => 'Refunded'],
            ],
        ]);
    }

    public function returns()
    {
        $query = DB::table('return_requests as r')
            ->join('orders as o', 'o.id', '=', 'r.order_id')
            ->join('users as u', 'u.id', '=', 'r.customer_id')
            ->select('r.id', 'r.reason', 'r.status', 'r.requested_amount', 'r.created_at', 'o.order_number', 'u.full_name')
            ->orderByDesc('r.created_at');

        return view('admin.module-list', [
            'title' => 'Returns & refunds',
            'sectionTitle' => 'Returns & refunds',
            'description' => 'Review return requests and track manual refund processing.',
            'columns' => ['Order', 'Customer', 'Reason', 'Requested', 'Status', 'Date'],
            'records' => $query->paginate(20)->withQueryString()->through(fn ($return) => [
                'id' => $return->id,
                'cells' => [
                    '#' . $return->order_number,
                    $return->full_name,
                    Str::limit($return->reason, 55),
                    '₹' . number_format((float) $return->requested_amount, 2),
                    ucfirst(str_replace('_', ' ', $return->status)),
                    \Illuminate\Support\Carbon::parse($return->created_at)->format('M j, Y'),
                ],
                'status_url' => route('admin.returns.status', $return->id),
                'status_options' => ['approved' => 'Approve', 'rejected' => 'Reject', 'refund_pending' => 'Refund pending', 'refunded' => 'Mark refunded'],
            ]),
            'filters' => [],
            'notice' => 'Refund status is recorded here; the current website does not connect to a payment gateway, so it does not move money.',
        ]);
    }

    public function updateReturnStatus(Request $request, int $returnId)
    {
        $return = DB::table('return_requests')->where('id', $returnId)->first();
        abort_if(! $return, 404);
        $validated = $request->validate([
            'status' => ['required', Rule::in(['approved', 'rejected', 'refund_pending', 'refunded'])],
            'admin_note' => ['nullable', 'string', 'max:4000'],
        ]);
        if ($validated['status'] === 'refunded') {
            abort_if(! in_array($return->status, ['refund_pending', 'approved'], true), 422, 'Approve the request before marking it refunded.');
        }
        DB::table('return_requests')->where('id', $returnId)->update([
            'status' => $validated['status'],
            'admin_note' => $validated['admin_note'] ?: null,
            'processed_by' => $request->session()->get('user_id'),
            'processed_at' => now(),
            'updated_at' => now(),
        ]);
        if ($validated['status'] === 'refunded') {
            DB::table('payments')->where('order_id', $return->order_id)->whereIn('status', ['paid', 'refund_pending'])->update([
                'status' => 'refunded',
                'refunded_at' => now(),
                'updated_at' => now(),
            ]);
        }
        $this->log($request, 'return.status', 'Return request #' . $returnId . ' changed to ' . $validated['status']);

        return back()->with('success', 'Return/refund status recorded. Any money transfer must be handled manually.');
    }

    private function productRules(?int $productId = null): array
    {
        return [
            'name' => ['required', 'string', 'max:180'],
            'seller_id' => ['required', 'integer', 'exists:seller_profiles,user_id'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'description' => ['required', 'string', 'max:20000'],
            'price' => ['required', 'numeric', 'min:0.01', 'max:9999999999'],
            'compare_at_price' => ['nullable', 'numeric', 'gte:price'],
            'stock_quantity' => ['required', 'integer', 'min:0', 'max:4294967295'],
            'sku' => ['nullable', 'string', 'max:80', Rule::unique('products', 'sku')->where(fn ($query) => $query->where('seller_id', request()->input('seller_id')))->ignore($productId)],
            'primary_image' => ['nullable', 'url', 'max:500'],
        ];
    }

    private function uniqueProductSlug(string $name): string
    {
        return Str::limit(Str::slug($name) ?: 'product', 195, '') . '-' . Str::lower(Str::random(6));
    }

    private function categoryRules(?int $categoryId = null): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'parent_id' => ['nullable', 'integer', 'exists:categories,id'],
            'description' => ['nullable', 'string', 'max:500'],
            'image_path' => ['nullable', 'url', 'max:500'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    private function categoryForm(?object $category)
    {
        $options = DB::table('categories')
            ->when($category, fn ($query) => $query->where('id', '!=', $category->id))
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();

        return view('admin.form', [
            'title' => $category ? 'Edit category' : 'Add category',
            'sectionTitle' => 'Categories',
            'description' => 'Manage category names, hierarchy, images and storefront visibility.',
            'action' => $category ? route('admin.categories.update', $category->id) : route('admin.categories.store'),
            'httpMethod' => $category ? 'PUT' : 'POST',
            'submitLabel' => $category ? 'Save category' : 'Create category',
            'fields' => [
                ['name' => 'name', 'label' => 'Category name', 'required' => true, 'value' => old('name', $category->name ?? '')],
                ['name' => 'parent_id', 'label' => 'Parent category (optional)', 'type' => 'select', 'value' => old('parent_id', $category->parent_id ?? ''), 'options' => ['' => 'No parent'] + $options],
                ['name' => 'description', 'label' => 'Description', 'type' => 'textarea', 'value' => old('description', $category->description ?? '')],
                ['name' => 'image_path', 'label' => 'Image URL', 'value' => old('image_path', $category->image_path ?? '')],
                ['name' => 'sort_order', 'label' => 'Sort order', 'type' => 'number', 'value' => old('sort_order', $category->sort_order ?? 0), 'required' => true],
                ['name' => 'is_active', 'label' => 'Visible in store', 'type' => 'checkbox', 'value' => old('is_active', $category ? (bool) $category->is_active : true)],
            ],
        ]);
    }

    private function allowedOrderStatuses(string $status): array
    {
        return [
            'pending' => ['confirmed' => 'Confirm', 'cancelled' => 'Cancel'],
            'confirmed' => ['processing' => 'Start processing', 'cancelled' => 'Cancel'],
            'processing' => ['shipped' => 'Mark shipped', 'cancelled' => 'Cancel'],
            'shipped' => ['delivered' => 'Mark delivered'],
            'delivered' => [],
            'cancelled' => [],
            'refunded' => [],
        ][$status] ?? [];
    }

    private function guardLastActiveAdmin(object $user, string $newStatus): void
    {
        if ($user->role === 'admin' && $user->status === 'active' && $newStatus !== 'active') {
            abort_if(DB::table('users')->where('role', 'admin')->where('status', 'active')->count() <= 1, 422, 'The last active admin cannot be suspended or deleted.');
        }
    }

    private function assignSuperAdminRoleIfUnassigned(int $userId): void
    {
        $roleId = DB::table('admin_roles')->where('name', 'Super administrator')->value('id');
        if ($roleId) {
            DB::table('admin_user_roles')->updateOrInsert(
                ['user_id' => $userId],
                ['role_id' => $roleId, 'created_at' => now(), 'updated_at' => now()]
            );
        }
    }

    private function log(Request $request, string $eventKey, string $description): void
    {
        DB::table('admin_activity_logs')->insert([
            'admin_id' => $request->session()->get('user_id'),
            'event_key' => $eventKey,
            'description' => Str::limit($description, 500, ''),
            'created_at' => now(),
        ]);
    }
}
