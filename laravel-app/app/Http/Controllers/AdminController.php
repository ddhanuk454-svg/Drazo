<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AdminController extends Controller
{
    public function loginForm()
    {
        return view('admin.login');
    }

    public function login(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $admin = DB::table('users')
            ->where('email', strtolower(trim($validated['email'])))
            ->where('role', 'admin')
            ->where('status', 'active')
            ->first(['id', 'full_name', 'password_hash']);

        if (! $admin || ! Hash::check($validated['password'], $admin->password_hash)) {
            return back()->withErrors(['email' => 'Email or password is incorrect.'])->withInput();
        }

        DB::table('users')->where('id', $admin->id)->update(['last_login_at' => now()]);
        $request->session()->regenerate();
        $request->session()->put([
            'user_id' => $admin->id,
            'user_name' => $admin->full_name,
        ]);

        return redirect()->route('admin.dashboard');
    }

    public function dashboard()
    {
        $monthStart = now()->startOfMonth();
        $stats = [
            'customers' => DB::table('users')->where('role', 'customer')->count(),
            'sellers' => DB::table('seller_profiles')->count(),
            'products' => DB::table('products')->count(),
            'orders' => DB::table('orders')->count(),
            'pending_orders' => DB::table('orders')->where('status', 'pending')->count(),
            'pending_sellers' => DB::table('seller_profiles')->where('status', 'pending')->count(),
            'pending_products' => DB::table('products')->where('status', 'pending')->count(),
            'revenue' => DB::table('orders')->where('status', 'delivered')->sum('grand_total'),
            'month_revenue' => DB::table('orders')
                ->where('status', 'delivered')
                ->where('placed_at', '>=', $monthStart)
                ->sum('grand_total'),
        ];

        $monthlySales = collect(range(5, 0))->map(function (int $monthsAgo): array {
            $month = now()->startOfMonth()->subMonths($monthsAgo);
            $nextMonth = $month->copy()->addMonth();

            return [
                'label' => $month->format('M'),
                'value' => (float) DB::table('orders')
                    ->where('status', 'delivered')
                    ->where('placed_at', '>=', $month)
                    ->where('placed_at', '<', $nextMonth)
                    ->sum('grand_total'),
            ];
        });
        $chartMax = max(1, (float) $monthlySales->max('value'));
        $recentOrders = DB::table('orders as o')
            ->join('users as u', 'u.id', '=', 'o.customer_id')
            ->orderByDesc('o.placed_at')
            ->limit(8)
            ->get([
                'o.order_number',
                'o.grand_total',
                'o.status',
                'o.placed_at',
                'u.full_name as customer_name',
            ]);

        $recentActivities = DB::table('admin_activity_logs as a')
            ->leftJoin('users as u', 'u.id', '=', 'a.admin_id')
            ->orderByDesc('a.created_at')
            ->limit(8)
            ->get(['a.event_key', 'a.description', 'a.created_at', 'u.full_name as admin_name']);

        return view('admin.dashboard', compact('stats', 'monthlySales', 'chartMax', 'recentOrders', 'recentActivities'));
    }

    public function logout(Request $request)
    {
        $request->session()->forget(['user_id', 'user_name']);
        $request->session()->regenerate();

        return redirect()->route('admin.login')->with('success', 'You have been signed out.');
    }
}
