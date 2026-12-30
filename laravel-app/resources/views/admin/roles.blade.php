@extends('admin.layout')
@section('title', 'Admin roles & permissions | DRAZOE')
@section('section-title', 'Roles & permissions')
@section('content')
<div class="admin-page-heading">
    <div><span class="admin-eyebrow">ACCESS CONTROL</span><h1>Admin roles & permissions</h1><p>Create least-privilege admin roles and assign them to administrators.</p></div>
    <div class="admin-heading-actions"><a class="admin-secondary-button" href="{{ route('admin.roles.admins.create') }}"><i class="fa-solid fa-user-plus" aria-hidden="true"></i> Add admin</a><a class="admin-primary-link" href="{{ route('admin.roles.create') }}"><i class="fa-solid fa-plus" aria-hidden="true"></i> Add role</a></div>
</div>
@if(session('success'))<div class="admin-flash success" role="status"><i class="fa-solid fa-circle-check" aria-hidden="true"></i>{{ session('success') }}</div>@endif
@if($errors->any())<div class="admin-flash error" role="alert"><i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>{{ $errors->first() }}</div>@endif
<section class="admin-panel admin-table-panel">
    <div class="admin-panel-heading"><div><h2>Admin roles</h2><p>Permission groups available to administrators.</p></div></div>
    <div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Role</th><th>Permissions</th><th>Assigned admins</th><th>Actions</th></tr></thead><tbody>
        @forelse($roles as $role)
            @php($permissions = json_decode($role->permissions, true) ?: [])
            <tr>
                <td><strong>{{ $role->name }}</strong></td>
                <td>{{ in_array('*', $permissions, true) ? 'All permissions' : count($permissions) . ' permissions' }}</td>
                <td>{{ $roleAssignments->where('role_id', $role->id)->count() }}</td>
                <td class="admin-row-actions">
                    @if($role->name !== 'Super administrator')<a class="admin-row-link" href="{{ route('admin.roles.edit', $role->id) }}">Edit</a>
                    <form method="post" action="{{ route('admin.roles.destroy', $role->id) }}" class="admin-inline-form" onsubmit="return confirm('Delete this role? It must not be assigned to any admin.');">@csrf @method('DELETE')<button class="admin-row-button danger" type="submit">Delete</button></form>
                    @else<span class="admin-protected-label"><i class="fa-solid fa-lock" aria-hidden="true"></i> Protected</span>@endif
                </td>
            </tr>
        @empty<tr><td colspan="4">No admin roles are configured.</td></tr>@endforelse
    </tbody></table></div>
</section>
<section class="admin-panel admin-table-panel">
    <div class="admin-panel-heading"><div><h2>Administrator accounts</h2><p>Assign roles or suspend accounts. At least one active role manager is required.</p></div></div>
    <div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Administrator</th><th>Email</th><th>Status</th><th>Role</th><th>Actions</th></tr></thead><tbody>
        @forelse($roleAssignments as $admin)
            <tr>
                <td>{{ $admin->full_name }}</td><td>{{ $admin->email }}</td><td>{{ ucfirst($admin->status) }}</td>
                <td>
                    <form class="admin-inline-form" method="post" action="{{ route('admin.roles.assign', $admin->id) }}">@csrf
                        <select name="role_id" aria-label="Role for {{ $admin->full_name }}">
                            @foreach($roleOptions as $id => $name)<option value="{{ $id }}" @selected((int) $id === (int) $admin->role_id)>{{ $name }}</option>@endforeach
                        </select>
                        <button class="admin-row-button" type="submit">Assign</button>
                    </form>
                </td>
                <td><form class="admin-inline-form" method="post" action="{{ route('admin.roles.admins.status', $admin->id) }}">@csrf
                    <input type="hidden" name="status" value="{{ $admin->status === 'active' ? 'suspended' : 'active' }}">
                    <button class="admin-row-button" type="submit">{{ $admin->status === 'active' ? 'Suspend' : 'Activate' }}</button>
                </form></td>
            </tr>
        @empty<tr><td colspan="5">No administrator accounts.</td></tr>@endforelse
    </tbody></table></div>
</section>
@endsection
