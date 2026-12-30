<?php

use App\Http\Controllers\SellerDashboardController;
use App\Http\Controllers\SocialAuthController;
use App\Http\Controllers\StorefrontController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminContentController;
use App\Http\Controllers\AdminManagementController;
use App\Http\Controllers\AdminSecurityController;
use Illuminate\Support\Facades\Route;

Route::get('/', [StorefrontController::class, 'home'])->name('home');
Route::get('/seller/login', [SellerDashboardController::class, 'loginForm'])->name('seller.login');
Route::post('/seller/login', [SellerDashboardController::class, 'login'])->name('seller.login.submit');
Route::post('/seller/logout', [SellerDashboardController::class, 'logout'])->name('seller.logout');
Route::get('/seller/apply', [SellerDashboardController::class, 'application'])->name('seller.apply');
Route::post('/seller/apply', [SellerDashboardController::class, 'submitApplication'])->name('seller.apply.submit');
Route::get('/admin/login', [AdminController::class, 'loginForm'])->name('admin.login');
Route::post('/admin/login', [AdminController::class, 'login'])->middleware('throttle:5,1')->name('admin.login.submit');
Route::prefix('admin')->name('admin.')->middleware('admin')->group(function () {
    Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::post('/logout', [AdminController::class, 'logout'])->name('logout');

    Route::middleware('admin.permission:users.manage')->group(function () {
        Route::get('/users', [AdminManagementController::class, 'users'])->name('users');
        Route::get('/users/create', [AdminManagementController::class, 'createUser'])->name('users.create');
        Route::post('/users', [AdminManagementController::class, 'storeUser'])->name('users.store');
        Route::get('/users/{userId}', [AdminManagementController::class, 'userDetails'])->whereNumber('userId')->name('users.show');
        Route::get('/users/{userId}/edit', [AdminManagementController::class, 'editUser'])->whereNumber('userId')->name('users.edit');
        Route::put('/users/{userId}', [AdminManagementController::class, 'updateUser'])->whereNumber('userId')->name('users.update');
        Route::post('/users/{userId}/status', [AdminManagementController::class, 'userStatus'])->whereNumber('userId')->name('users.status');
        Route::delete('/users/{userId}', [AdminManagementController::class, 'deleteUser'])->whereNumber('userId')->name('users.destroy');
    });

    Route::middleware('admin.permission:sellers.manage')->group(function () {
        Route::get('/sellers', [AdminManagementController::class, 'sellers'])->name('sellers');
        Route::get('/sellers/create', [AdminManagementController::class, 'createSeller'])->name('sellers.create');
        Route::post('/sellers', [AdminManagementController::class, 'storeSeller'])->name('sellers.store');
        Route::get('/sellers/{sellerId}', [AdminManagementController::class, 'sellerDetails'])->whereNumber('sellerId')->name('sellers.show');
        Route::post('/sellers/{sellerId}/status', [AdminManagementController::class, 'updateSellerStatus'])->whereNumber('sellerId')->name('sellers.status');
        Route::post('/sellers/{sellerId}/commission', [AdminManagementController::class, 'updateSellerCommission'])->whereNumber('sellerId')->name('sellers.commission');
    });

    Route::middleware('admin.permission:catalog.manage')->group(function () {
        Route::get('/products', [AdminManagementController::class, 'products'])->name('products');
        Route::get('/products/create', [AdminManagementController::class, 'createProduct'])->name('products.create');
        Route::post('/products', [AdminManagementController::class, 'storeProduct'])->name('products.store');
        Route::get('/products/{productId}/edit', [AdminManagementController::class, 'editProduct'])->whereNumber('productId')->name('products.edit');
        Route::put('/products/{productId}', [AdminManagementController::class, 'updateProduct'])->whereNumber('productId')->name('products.update');
        Route::post('/products/{productId}/status', [AdminManagementController::class, 'productStatus'])->whereNumber('productId')->name('products.status');
        Route::post('/products/{productId}/feature', [AdminManagementController::class, 'productFeature'])->whereNumber('productId')->name('products.feature');
        Route::delete('/products/{productId}', [AdminManagementController::class, 'deleteProduct'])->whereNumber('productId')->name('products.destroy');
        Route::get('/categories', [AdminManagementController::class, 'categories'])->name('categories');
        Route::get('/categories/create', [AdminManagementController::class, 'createCategory'])->name('categories.create');
        Route::post('/categories', [AdminManagementController::class, 'storeCategory'])->name('categories.store');
        Route::get('/categories/{categoryId}/edit', [AdminManagementController::class, 'editCategory'])->whereNumber('categoryId')->name('categories.edit');
        Route::put('/categories/{categoryId}', [AdminManagementController::class, 'updateCategory'])->whereNumber('categoryId')->name('categories.update');
        Route::delete('/categories/{categoryId}', [AdminManagementController::class, 'deleteCategory'])->whereNumber('categoryId')->name('categories.destroy');
        Route::get('/reviews', [AdminContentController::class, 'reviews'])->name('reviews');
        Route::post('/reviews/{reviewId}/status', [AdminContentController::class, 'updateReviewStatus'])->whereNumber('reviewId')->name('reviews.status');
    });

    Route::middleware('admin.permission:orders.manage')->group(function () {
        Route::get('/orders', [AdminManagementController::class, 'orders'])->name('orders');
        Route::post('/orders/{orderId}/status', [AdminManagementController::class, 'updateOrderStatus'])->whereNumber('orderId')->name('orders.status');
        Route::get('/returns', [AdminManagementController::class, 'returns'])->name('returns');
        Route::post('/returns/{returnId}/status', [AdminManagementController::class, 'updateReturnStatus'])->whereNumber('returnId')->name('returns.status');
    });

    Route::middleware('admin.permission:payments.view')->group(function () {
        Route::get('/payments', [AdminManagementController::class, 'payments'])->name('payments');
    });

    Route::middleware('admin.permission:marketing.manage')->group(function () {
        Route::get('/{kind}', [AdminContentController::class, 'marketing'])->whereIn('kind', ['coupons', 'campaigns', 'banners'])->name('marketing.index');
        Route::get('/{kind}/create', [AdminContentController::class, 'createMarketing'])->whereIn('kind', ['coupons', 'campaigns', 'banners'])->name('marketing.create');
        Route::post('/{kind}', [AdminContentController::class, 'storeMarketing'])->whereIn('kind', ['coupons', 'campaigns', 'banners'])->name('marketing.store');
        Route::get('/{kind}/{itemId}/edit', [AdminContentController::class, 'editMarketing'])->whereIn('kind', ['coupons', 'campaigns', 'banners'])->whereNumber('itemId')->name('marketing.edit');
        Route::put('/{kind}/{itemId}', [AdminContentController::class, 'updateMarketing'])->whereIn('kind', ['coupons', 'campaigns', 'banners'])->whereNumber('itemId')->name('marketing.update');
        Route::post('/{kind}/{itemId}/status', [AdminContentController::class, 'toggleMarketing'])->whereIn('kind', ['coupons', 'campaigns', 'banners'])->whereNumber('itemId')->name('marketing.status');
        Route::delete('/{kind}/{itemId}', [AdminContentController::class, 'deleteMarketing'])->whereIn('kind', ['coupons', 'campaigns', 'banners'])->whereNumber('itemId')->name('marketing.destroy');
    });

    Route::middleware('admin.permission:site.manage')->group(function () {
        Route::get('/settings', [AdminContentController::class, 'settings'])->name('settings');
        Route::put('/settings', [AdminContentController::class, 'updateSettings'])->name('settings.update');
    });

    Route::middleware('admin.permission:reports.view')->group(function () {
        Route::get('/reports', [AdminContentController::class, 'reports'])->name('reports');
        Route::get('/reports/export', [AdminContentController::class, 'export'])->name('reports.export');
    });

    Route::middleware('admin.permission:support.manage')->group(function () {
        Route::get('/complaints', [AdminContentController::class, 'complaints'])->name('complaints');
        Route::get('/complaints/{complaintId}/edit', [AdminContentController::class, 'editComplaint'])->whereNumber('complaintId')->name('complaints.edit');
        Route::put('/complaints/{complaintId}', [AdminContentController::class, 'updateComplaint'])->whereNumber('complaintId')->name('complaints.update');
        Route::get('/tickets', [AdminContentController::class, 'tickets'])->name('tickets');
        Route::get('/tickets/create', [AdminContentController::class, 'createTicket'])->name('tickets.create');
        Route::post('/tickets', [AdminContentController::class, 'storeTicket'])->name('tickets.store');
        Route::get('/tickets/{ticketId}/edit', [AdminContentController::class, 'editTicket'])->whereNumber('ticketId')->name('tickets.edit');
        Route::put('/tickets/{ticketId}', [AdminContentController::class, 'updateTicket'])->whereNumber('ticketId')->name('tickets.update');
    });

    Route::middleware('admin.permission:admins.manage')->group(function () {
        Route::get('/roles', [AdminSecurityController::class, 'roles'])->name('roles');
        Route::get('/roles/create', [AdminSecurityController::class, 'createRole'])->name('roles.create');
        Route::post('/roles', [AdminSecurityController::class, 'storeRole'])->name('roles.store');
        Route::get('/roles/admins/create', [AdminSecurityController::class, 'createAdmin'])->name('roles.admins.create');
        Route::post('/roles/admins', [AdminSecurityController::class, 'storeAdmin'])->name('roles.admins.store');
        Route::post('/roles/admins/{userId}/status', [AdminSecurityController::class, 'adminStatus'])->whereNumber('userId')->name('roles.admins.status');
        Route::get('/roles/{roleId}/edit', [AdminSecurityController::class, 'editRole'])->whereNumber('roleId')->name('roles.edit');
        Route::put('/roles/{roleId}', [AdminSecurityController::class, 'updateRole'])->whereNumber('roleId')->name('roles.update');
        Route::delete('/roles/{roleId}', [AdminSecurityController::class, 'deleteRole'])->whereNumber('roleId')->name('roles.destroy');
        Route::post('/roles/users/{userId}', [AdminSecurityController::class, 'assignRole'])->whereNumber('userId')->name('roles.assign');
    });

    Route::middleware('admin.permission:profile.manage')->group(function () {
        Route::get('/profile', [AdminSecurityController::class, 'profile'])->name('profile');
        Route::put('/profile', [AdminSecurityController::class, 'updateProfile'])->name('profile.update');
        Route::post('/password', [AdminSecurityController::class, 'updatePassword'])->name('password.update');
    });
});
Route::get('/auth/{provider}/redirect', [SocialAuthController::class, 'redirect'])->whereIn('provider', ['google', 'facebook'])->name('social.redirect');
Route::get('/auth/{provider}/callback', [SocialAuthController::class, 'callback'])->whereIn('provider', ['google', 'facebook'])->name('social.callback');
Route::prefix('seller')->name('seller.')->middleware('seller')->group(function () {
    Route::get('/', [SellerDashboardController::class, 'dashboard'])->name('dashboard');
    Route::get('/products', [SellerDashboardController::class, 'products'])->name('products');
    Route::get('/products/create', [SellerDashboardController::class, 'createProduct'])->name('products.create');
    Route::post('/products', [SellerDashboardController::class, 'storeProduct'])->name('products.store');
    Route::get('/products/{productId}/edit', [SellerDashboardController::class, 'editProduct'])->whereNumber('productId')->name('products.edit');
    Route::put('/products/{productId}', [SellerDashboardController::class, 'updateProduct'])->whereNumber('productId')->name('products.update');
    Route::get('/inventory', [SellerDashboardController::class, 'inventory'])->name('inventory');
    Route::put('/inventory/{productId}', [SellerDashboardController::class, 'updateInventory'])->whereNumber('productId')->name('inventory.update');
    Route::get('/orders', [SellerDashboardController::class, 'orders'])->name('orders');
    Route::put('/orders/{sellerOrderId}', [SellerDashboardController::class, 'updateOrder'])->whereNumber('sellerOrderId')->name('orders.update');
    Route::get('/customers', [SellerDashboardController::class, 'customers'])->name('customers');
    Route::get('/earnings', [SellerDashboardController::class, 'earnings'])->name('earnings');
    Route::get('/commission', [SellerDashboardController::class, 'commission'])->name('commission');
    Route::get('/reviews', [SellerDashboardController::class, 'reviews'])->name('reviews');
    Route::get('/settings', [SellerDashboardController::class, 'settings'])->name('settings');
    Route::put('/settings', [SellerDashboardController::class, 'updateSettings'])->name('settings.update');
    Route::get('/profile', [SellerDashboardController::class, 'profile'])->name('profile');
    Route::put('/profile', [SellerDashboardController::class, 'updateProfile'])->name('profile.update');
});
Route::get('/shop', [StorefrontController::class, 'shop'])->name('shop');
Route::get('/about', [StorefrontController::class, 'about'])->name('about');
Route::get('/contact', [StorefrontController::class, 'contact'])->name('contact');
Route::post('/contact', [StorefrontController::class, 'submitContact'])->name('contact.submit');
Route::get('/privacy-policy', [StorefrontController::class, 'privacy'])->name('privacy');
Route::get('/terms-and-conditions', [StorefrontController::class, 'terms'])->name('terms');
Route::get('/checkout', [StorefrontController::class, 'checkout'])->name('checkout');
Route::post('/checkout', [StorefrontController::class, 'placeOrder'])->name('checkout.place');
Route::post('/checkout/coupon', [StorefrontController::class, 'applyCoupon'])->name('checkout.coupon.apply');
Route::delete('/checkout/coupon', [StorefrontController::class, 'removeCoupon'])->name('checkout.coupon.remove');
Route::get('/product/{id}', [StorefrontController::class, 'product'])->name('product');
Route::get('/search-suggestions', [StorefrontController::class, 'suggestions'])->name('search.suggestions');
Route::get('/cart', [StorefrontController::class, 'cart'])->name('cart');
Route::post('/cart', [StorefrontController::class, 'cartUpdate'])->name('cart.update');
Route::get('/login', [StorefrontController::class, 'loginForm'])->name('login');
Route::post('/login', [StorefrontController::class, 'login'])->name('login.submit');
Route::get('/register', [StorefrontController::class, 'registerForm'])->name('register');
Route::post('/register', [StorefrontController::class, 'register'])->name('register.submit');
Route::post('/logout', [StorefrontController::class, 'logout'])->name('logout');
Route::get('/profile', [StorefrontController::class, 'profile'])->name('profile');
