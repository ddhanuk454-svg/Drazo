<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AdminSecurityController extends Controller
{
    private function permissions(): array
    {
        return [
            'users.manage' => 'Manage users',
            'sellers.manage' => 'Manage sellers',
            'catalog.manage' => 'Manage products, categories and reviews',
            'orders.manage' => 'Manage orders and returns',
            'payments.view' => 'View payment records',
            'marketing.manage' => 'Manage coupons, campaigns and banners',
            'site.manage' => 'Manage website settings',
            'reports.view' => 'View and export reports',
            'support.manage' => 'Manage complaints and support tickets',
            'admins.manage' => 'Manage admins, roles and permissions',
            'profile.manage' => 'Manage own admin profile and password',
        ];
    }

    public function roles()
    {
        $roles = DB::table('admin_roles')->orderBy('name')->get();
        $roleAssignments = DB::table('admin_user_roles as aur')
            ->join('admin_roles as ar', 'ar.id', '=', 'aur.role_id')
            ->join('users as u', 'u.id', '=', 'aur.user_id')
            ->where('u.role', 'admin')
            ->orderBy('u.full_name')
            ->get(['u.id', 'u.full_name', 'u.email', 'u.status', 'ar.id as role_id', 'ar.name as role_name']);
        $adminOptions = DB::table('users')->where('role', 'admin')->orderBy('full_name')->get(['id', 'full_name', 'email']);

        return view('admin.roles', [
            'roles' => $roles,
            'roleAssignments' => $roleAssignments,
            'adminOptions' => $adminOptions,
            'roleOptions' => $roles->pluck('name', 'id'),
        ]);
    }

    public function createAdmin()
    {
        return view('admin.form', [
            'title' => 'Add administrator',
            'sectionTitle' => 'Roles & permissions',
            'description' => 'Create an admin login and assign a least-privilege role.',
            'action' => route('admin.roles.admins.store'),
            'httpMethod' => 'POST',
            'submitLabel' => 'Create administrator',
            'fields' => [
                ['name' => 'full_name', 'label' => 'Full name', 'required' => true],
                ['name' => 'email', 'label' => 'Email address', 'type' => 'email', 'required' => true],
                ['name' => 'password', 'label' => 'Temporary password (minimum 12 characters)', 'type' => 'password', 'required' => true],
                ['name' => 'role_id', 'label' => 'Admin role', 'type' => 'select', 'required' => true, 'options' => DB::table('admin_roles')->orderBy('name')->pluck('name', 'id')->all()],
            ],
        ]);
    }

    public function storeAdmin(Request $request)
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'password' => ['required', 'string', 'min:12', 'max:72'],
            'role_id' => ['required', 'integer', 'exists:admin_roles,id'],
        ]);
        $role = DB::table('admin_roles')->where('id', $validated['role_id'])->first();
        $this->ensureCanGrant($request, json_decode($role->permissions, true) ?: []);
        $now = now();
        DB::transaction(function () use ($validated, $now): void {
            $userId = DB::table('users')->insertGetId([
                'full_name' => trim($validated['full_name']),
                'email' => strtolower(trim($validated['email'])),
                'password_hash' => Hash::make($validated['password']),
                'role' => 'admin',
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            DB::table('admin_user_roles')->insert([
                'user_id' => $userId,
                'role_id' => $validated['role_id'],
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        });
        $this->log($request, 'admin.created', 'Created administrator ' . $validated['email']);

        return redirect()->route('admin.roles')->with('success', 'Administrator account created.');
    }

    public function createRole()
    {
        return view('admin.form', [
            'title' => 'Create admin role',
            'sectionTitle' => 'Roles & permissions',
            'description' => 'Grant only the sections this administrator needs.',
            'action' => route('admin.roles.store'),
            'httpMethod' => 'POST',
            'submitLabel' => 'Create role',
            'fields' => [
                ['name' => 'name', 'label' => 'Role name', 'required' => true],
                ['name' => 'permissions', 'label' => 'Permissions', 'type' => 'checkbox-group', 'value' => [], 'options' => $this->permissions()],
            ],
        ]);
    }

    public function storeRole(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:admin_roles,name'],
            'permissions' => ['required', 'array', 'min:1'],
            'permissions.*' => ['required', Rule::in(array_keys($this->permissions()))],
        ]);
        DB::table('admin_roles')->insert([
            'name' => trim($validated['name']),
            'permissions' => json_encode(array_values(array_unique($validated['permissions']))),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->log($request, 'admin.role.created', 'Created admin role ' . $validated['name']);

        return redirect()->route('admin.roles')->with('success', 'Admin role created.');
    }

    public function editRole(int $roleId)
    {
        $role = DB::table('admin_roles')->where('id', $roleId)->first();
        abort_if(! $role, 404);
        abort_if($role->name === 'Super administrator', 403, 'The super administrator role is protected.');
        $permissions = json_decode($role->permissions, true);

        return view('admin.form', [
            'title' => 'Edit admin role',
            'sectionTitle' => 'Roles & permissions',
            'description' => 'Choose the modules available to this role.',
            'action' => route('admin.roles.update', $roleId),
            'httpMethod' => 'PUT',
            'submitLabel' => 'Save role',
            'fields' => [
                ['name' => 'name', 'label' => 'Role name', 'required' => true, 'value' => old('name', $role->name)],
                ['name' => 'permissions', 'label' => 'Permissions', 'type' => 'checkbox-group', 'value' => old('permissions', is_array($permissions) ? $permissions : []), 'options' => $this->permissions()],
            ],
        ]);
    }

    public function updateRole(Request $request, int $roleId)
    {
        $role = DB::table('admin_roles')->where('id', $roleId)->first();
        abort_if(! $role, 404);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('admin_roles', 'name')->ignore($roleId)],
            'permissions' => ['required', 'array', 'min:1'],
            'permissions.*' => ['required', Rule::in(array_keys($this->permissions()))],
        ]);
        $this->ensureCanGrant($request, $validated['permissions']);
        $actorRoleId = DB::table('admin_user_roles')->where('user_id', $request->session()->get('user_id'))->value('role_id');
        if ((int) $actorRoleId === $roleId && ! in_array('admins.manage', $validated['permissions'], true)) {
            abort(422, 'You cannot remove your own permission to manage admin roles.');
        }
        DB::table('admin_roles')->where('id', $roleId)->update([
            'name' => trim($validated['name']),
            'permissions' => json_encode(array_values(array_unique($validated['permissions']))),
            'updated_at' => now(),
        ]);
        $this->log($request, 'admin.role.updated', 'Updated admin role ' . $validated['name']);

        return redirect()->route('admin.roles')->with('success', 'Admin role updated.');
    }

    public function deleteRole(Request $request, int $roleId)
    {
        $role = DB::table('admin_roles')->where('id', $roleId)->first();
        abort_if(! $role, 404);
        abort_if($role->name === 'Super administrator', 422, 'The super administrator role cannot be deleted.');
        abort_if(DB::table('admin_user_roles')->where('role_id', $roleId)->exists(), 422, 'Move assigned admins to another role before deleting this role.');
        DB::table('admin_roles')->where('id', $roleId)->delete();
        $this->log($request, 'admin.role.deleted', 'Deleted admin role ' . $role->name);

        return back()->with('success', 'Unused admin role deleted.');
    }

    public function assignRole(Request $request, int $userId)
    {
        $admin = DB::table('users')->where('id', $userId)->where('role', 'admin')->first();
        abort_if(! $admin, 404);
        $validated = $request->validate(['role_id' => ['required', 'integer', 'exists:admin_roles,id']]);
        $newRole = DB::table('admin_roles')->where('id', $validated['role_id'])->first();
        $newPermissions = json_decode($newRole->permissions, true) ?: [];
        $this->ensureCanGrant($request, $newPermissions);
        $currentAdminId = (int) $request->session()->get('user_id');
        $currentRoleId = DB::table('admin_user_roles')->where('user_id', $userId)->value('role_id');
        $oldRole = $currentRoleId ? DB::table('admin_roles')->where('id', $currentRoleId)->first() : null;
        $oldPermissions = $oldRole ? (json_decode($oldRole->permissions, true) ?: []) : [];
        $hasAdminManagement = fn (array $permissions): bool => in_array('*', $permissions, true) || in_array('admins.manage', $permissions, true);
        if ($userId === $currentAdminId && ! $hasAdminManagement($newPermissions)) {
            abort(422, 'You cannot remove your own permission to manage admin roles.');
        }
        if ($hasAdminManagement($oldPermissions) && ! $hasAdminManagement($newPermissions)) {
            abort_if($this->activeAdminsWithRoleManagement() <= 1, 422, 'At least one active admin must retain role-management access.');
        }

        DB::table('admin_user_roles')->updateOrInsert(
            ['user_id' => $userId],
            ['role_id' => $newRole->id, 'created_at' => now(), 'updated_at' => now()]
        );
        $this->log($request, 'admin.role.assigned', 'Assigned ' . $newRole->name . ' to ' . $admin->email);

        return back()->with('success', 'Admin role assigned.');
    }

    public function adminStatus(Request $request, int $userId)
    {
        $admin = DB::table('users')->where('id', $userId)->where('role', 'admin')->first();
        abort_if(! $admin, 404);
        abort_if($userId === (int) $request->session()->get('user_id'), 422, 'You cannot suspend your own account.');
        $validated = $request->validate(['status' => ['required', Rule::in(['active', 'suspended'])]]);
        if ($admin->status === 'active' && $validated['status'] !== 'active') {
            $roleId = DB::table('admin_user_roles')->where('user_id', $userId)->value('role_id');
            $role = $roleId ? DB::table('admin_roles')->where('id', $roleId)->first() : null;
            $permissions = $role ? (json_decode($role->permissions, true) ?: []) : [];
            if (in_array('*', $permissions, true) || in_array('admins.manage', $permissions, true)) {
                abort_if($this->activeAdminsWithRoleManagement() <= 1, 422, 'The last active admin with role-management access cannot be suspended.');
            }
        }
        DB::table('users')->where('id', $userId)->update(['status' => $validated['status'], 'updated_at' => now()]);
        $this->log($request, 'admin.status', 'Set admin #' . $userId . ' to ' . $validated['status']);

        return back()->with('success', 'Admin account status updated.');
    }

    public function profile(Request $request)
    {
        $admin = DB::table('users')->where('id', $request->session()->get('user_id'))->first();
        abort_if(! $admin, 404);

        return view('admin.profile', compact('admin'));
    }

    public function updateProfile(Request $request)
    {
        $adminId = (int) $request->session()->get('user_id');
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($adminId)],
        ]);
        DB::table('users')->where('id', $adminId)->update([
            'full_name' => trim($validated['full_name']),
            'email' => strtolower(trim($validated['email'])),
            'updated_at' => now(),
        ]);
        $request->session()->put('user_name', trim($validated['full_name']));
        $this->log($request, 'admin.profile.updated', 'Updated own admin profile');

        return back()->with('success', 'Admin profile updated.');
    }

    public function updatePassword(Request $request)
    {
        $adminId = (int) $request->session()->get('user_id');
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:12', 'max:72', 'confirmed'],
        ]);
        $admin = DB::table('users')->where('id', $adminId)->first(['password_hash']);
        abort_if(! $admin, 404);
        if (! Hash::check($validated['current_password'], $admin->password_hash)) {
            return back()->withErrors(['current_password' => 'Current password is incorrect.']);
        }
        DB::table('users')->where('id', $adminId)->update([
            'password_hash' => Hash::make($validated['password']),
            'updated_at' => now(),
        ]);
        $request->session()->regenerate();
        $this->log($request, 'admin.password.changed', 'Changed admin password');

        return back()->with('password_success', 'Password changed successfully.');
    }

    private function ensureCanGrant(Request $request, array $permissions): void
    {
        $actorRoleId = DB::table('admin_user_roles')->where('user_id', $request->session()->get('user_id'))->value('role_id');
        $actorRole = $actorRoleId ? DB::table('admin_roles')->where('id', $actorRoleId)->first() : null;
        $actorPermissions = $actorRole ? (json_decode($actorRole->permissions, true) ?: []) : [];
        abort_if(in_array('*', $permissions, true) && ! in_array('*', $actorPermissions, true), 403, 'Only a super administrator can grant full access.');
    }

    private function activeAdminsWithRoleManagement(): int
    {
        $assignments = DB::table('admin_user_roles as aur')
            ->join('admin_roles as ar', 'ar.id', '=', 'aur.role_id')
            ->join('users as u', 'u.id', '=', 'aur.user_id')
            ->where('u.role', 'admin')
            ->where('u.status', 'active')
            ->get(['ar.permissions']);

        return $assignments->filter(function ($assignment): bool {
            $permissions = json_decode($assignment->permissions, true) ?: [];

            return in_array('*', $permissions, true) || in_array('admins.manage', $permissions, true);
        })->count();
    }

    private function log(Request $request, string $eventKey, string $description): void
    {
        DB::table('admin_activity_logs')->insert([
            'admin_id' => $request->session()->get('user_id'),
            'event_key' => $eventKey,
            'description' => $description,
            'created_at' => now(),
        ]);
    }
}
