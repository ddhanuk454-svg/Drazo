@extends('admin.layout')
@section('title', $title . ' | DRAZOE')
@section('section-title', $sectionTitle)
@section('content')
<div class="admin-page-heading">
    <div><span class="admin-eyebrow">STORE MANAGEMENT</span><h1>{{ $title }}</h1><p>{{ $description }}</p></div>
    @isset($createUrl)<a class="admin-primary-link" href="{{ $createUrl }}"><i class="fa-solid fa-plus" aria-hidden="true"></i> Add new</a>@endisset
</div>
@if(session('success'))<div class="admin-flash success" role="status"><i class="fa-solid fa-circle-check" aria-hidden="true"></i>{{ session('success') }}</div>@endif
@if($errors->any())<div class="admin-flash error" role="alert"><i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>{{ $errors->first() }}</div>@endif
@isset($notice)<div class="admin-notice"><i class="fa-solid fa-circle-info" aria-hidden="true"></i>{{ $notice }}</div>@endisset
<section class="admin-panel">
    @if(!empty($filters))
        <form class="admin-filter-bar" method="get">
            @if(!empty($filters['search']))<label class="sr-only" for="admin-search">Search</label><input id="admin-search" type="search" name="q" value="{{ request('q') }}" placeholder="Search records">@endif
            @foreach(($filters['role'] ?? []) as $value => $label)
                @if($loop->first)<label class="sr-only" for="admin-role-filter">Account type</label><select id="admin-role-filter" name="role"><option value="">All account types</option>@endif
                <option value="{{ $value }}" @selected(request('role') === (string) $value)>{{ $label }}</option>
                @if($loop->last)</select>@endif
            @endforeach
            @foreach(($filters['status'] ?? []) as $value => $label)
                @if($loop->first)<label class="sr-only" for="admin-status-filter">Status</label><select id="admin-status-filter" name="status"><option value="">All statuses</option>@endif
                <option value="{{ $value }}" @selected(request('status') === (string) $value)>{{ $label }}</option>
                @if($loop->last)</select>@endif
            @endforeach
            <button type="submit" class="admin-secondary-button"><i class="fa-solid fa-filter" aria-hidden="true"></i> Apply</button>
            @if(request()->query())<a class="admin-clear-link" href="{{ url()->current() }}">Clear</a>@endif
        </form>
    @endif
    @if($records->isEmpty())
        <div class="admin-empty"><i class="fa-regular fa-folder-open" aria-hidden="true"></i><strong>No records found</strong><span>Try changing the filters or add a new record.</span></div>
    @else
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead><tr>@foreach($columns as $column)<th>{{ $column }}</th>@endforeach<th>Actions</th></tr></thead>
                <tbody>
                    @foreach($records as $record)
                        <tr>
                            @foreach($record['cells'] as $cell)<td>{{ $cell }}</td>@endforeach
                            <td class="admin-row-actions">
                                @isset($record['detail_url'])<a class="admin-row-link" href="{{ $record['detail_url'] }}">Details</a>@endisset
                                @isset($record['edit_url'])<a class="admin-row-link" href="{{ $record['edit_url'] }}">Edit</a>@endisset
                                @isset($record['status_url'])
                                    @if(!empty($record['status_options']))
                                        <form method="post" action="{{ $record['status_url'] }}" class="admin-inline-form">@csrf
                                            <select name="status" aria-label="Update status for record {{ $record['id'] }}">
                                                @foreach($record['status_options'] as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
                                            </select>
                                            <button class="admin-row-button" type="submit">Update</button>
                                        </form>
                                    @else
                                        <form method="post" action="{{ $record['status_url'] }}" class="admin-inline-form">@csrf
                                            <input type="hidden" name="{{ $record['status_field'] ?? 'status' }}" value="{{ $record['status_value'] }}">
                                            <button class="admin-row-button" type="submit">{{ $record['status_action'] }}</button>
                                        </form>
                                    @endif
                                @endisset
                                @isset($record['secondary_url'])
                                    <form method="post" action="{{ $record['secondary_url'] }}" class="admin-inline-form">@csrf
                                        <input type="hidden" name="{{ $record['secondary_field'] ?? 'status' }}" value="{{ $record['secondary_value'] }}">
                                        <button class="admin-row-button" type="submit">{{ $record['secondary_action'] }}</button>
                                    </form>
                                @endisset
                                @if(!empty($record['delete_url']) && ($record['can_delete'] ?? true))
                                    <form method="post" action="{{ $record['delete_url'] }}" class="admin-inline-form" onsubmit="return confirm('Delete this record? Linked records will be archived or protected.');">@csrf @method('DELETE')
                                        <button class="admin-row-button danger" type="submit">Delete</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if(method_exists($records, 'links'))<div class="admin-pagination">{{ $records->links() }}</div>@endif
    @endif
</section>
@endsection
