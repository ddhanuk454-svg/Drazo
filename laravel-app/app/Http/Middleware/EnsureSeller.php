<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class EnsureSeller
{
    public function handle(Request $request, Closure $next): Response
    {
        $userId = (int) $request->session()->get('user_id', 0);
        if ($userId < 1) {
            return redirect()->route('login');
        }

        $sellerExists = DB::table('users as u')
            ->join('seller_profiles as sp', 'sp.user_id', '=', 'u.id')
            ->where('u.id', $userId)
            ->where('u.role', 'seller')
            ->where('u.status', 'active')
            ->exists();
        abort_unless($sellerExists, 403, 'Seller access is required.');

        return $next($request);
    }
}
