<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminPermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $userId = (int) $request->session()->get('user_id', 0);
        $json = DB::table('admin_user_roles as aur')
            ->join('admin_roles as ar', 'ar.id', '=', 'aur.role_id')
            ->where('aur.user_id', $userId)
            ->value('ar.permissions');
        $permissions = is_string($json) ? json_decode($json, true) : $json;
        abort_unless(is_array($permissions) && (in_array('*', $permissions, true) || in_array($permission, $permissions, true)), 403, 'You do not have permission to access this section.');

        return $next($request);
    }
}
