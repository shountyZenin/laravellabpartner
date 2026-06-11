@extends('layouts.app')
@section('title', 'Roles & Permissions')
@section('content')
<h2 class="text-xl font-bold mb-6">Roles & Permissions</h2>
<div class="space-y-8">
    @foreach($roles as $role)
    <div class="bg-white rounded-lg border p-6">
        <h3 class="font-semibold text-lg mb-1">{{ $role->label }}</h3>
        <p class="text-sm text-gray-500 mb-4">Slug: {{ $role->name }}</p>
        @if($role->name === 'admin')
            <p class="text-sm text-gray-600">Admin bypasses all permission checks automatically.</p>
        @else
        <form method="POST" action="{{ route('admin.roles.permissions', $role) }}">
            @csrf @method('PUT')
            @foreach($permissions as $group => $groupPermissions)
            <div class="mb-4">
                <p class="text-xs font-semibold text-gray-400 uppercase mb-2">{{ $group }}</p>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                    @foreach($groupPermissions as $permission)
                    <label class="flex items-center gap-2 text-sm">
                        <input type="checkbox" name="permissions[]" value="{{ $permission->id }}"
                            @checked($role->permissions->contains('id', $permission->id)) class="rounded">
                        <span>{{ $permission->label }}</span>
                        <span class="text-gray-400 text-xs">({{ $permission->name }})</span>
                    </label>
                    @endforeach
                </div>
            </div>
            @endforeach
            <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700 mt-2">Save Permissions</button>
        </form>
        @endif
    </div>
    @endforeach
</div>
@endsection
