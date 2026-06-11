@extends('layouts.app')
@section('title', 'Collection Centers')
@section('subtitle', 'Manage partner centers and their pricing')
@section('content')
<div class="page-header">
    <div></div>
    <a href="{{ route('admin.centers.create') }}" class="btn-primary">Add Center</a>
</div>

<form method="GET" class="filter-bar">
    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search centers..." class="!w-auto min-w-[240px] flex-1">
    <button type="submit" class="btn-secondary">Search</button>
</form>

<div class="table-card overflow-hidden">
    <table>
        <thead>
            <tr>
                <th>Center</th>
                <th>Owner</th>
                <th>Email</th>
                <th>Status</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @forelse($centers as $center)
            <tr>
                <td class="font-semibold text-slate-900">{{ $center->center_name }}</td>
                <td>{{ $center->owner_name }}</td>
                <td class="text-slate-500">{{ $center->email }}</td>
                <td>
                    @if($center->is_active)
                        <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-600/20">Active</span>
                    @else
                        <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600 ring-1 ring-inset ring-slate-500/20">Inactive</span>
                    @endif
                </td>
                <td class="space-x-3 text-right">
                    <a href="{{ route('admin.centers.prices', $center) }}" class="link-primary">Prices</a>
                    <a href="{{ route('admin.centers.edit', $center) }}" class="link-primary">Edit</a>
                </td>
            </tr>
            @empty
            <tr><td colspan="5" class="empty-state">No centers found.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $centers->links() }}</div>
@endsection
