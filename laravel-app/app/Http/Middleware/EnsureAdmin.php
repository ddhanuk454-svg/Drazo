<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $userId = (int) $request->session()->get('user_id', 0);
        if ($userId < 1) {
            return redirect()->route('admin.login');
        }

        $isActiveAdmin = DB::table('users')
            ->where('id', $userId)
            ->where('role', 'admin')
            ->where('status', 'active')
            ->exists();
        abort_unless($isActiveAdmin, 403, 'Admin access is required.');

        $permissionsJson = DB::table('admin_user_roles as aur')
            ->join('admin_roles as ar', 'ar.id', '=', 'aur.role_id')
            ->where('aur.user_id', $userId)
            ->value('ar.permissions');
        $permissions = is_string($permissionsJson) ? json_decode($permissionsJson, true) : $permissionsJson;
        view()->share('adminPermissions', is_array($permissions) ? $permissions : []);

        return $next($request);
    }
}
