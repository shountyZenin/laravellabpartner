@extends('layouts.app')
@section('title', 'Edit Center')
@section('content')
<div class="max-w-xl">
    <h2 class="text-xl font-bold mb-6">Edit {{ $center->center_name }}</h2>
    <form method="POST" action="{{ route('admin.centers.update', $center) }}" class="bg-white rounded-lg border p-6 space-y-4 mb-6">
        @csrf @method('PUT')
        <div><label class="block text-sm font-medium mb-1">Center Name *</label><input name="center_name" value="{{ old('center_name', $center->center_name) }}" required class="w-full border rounded px-3 py-2"></div>
        <div><label class="block text-sm font-medium mb-1">Owner Name *</label><input name="owner_name" value="{{ old('owner_name', $center->owner_name) }}" required class="w-full border rounded px-3 py-2"></div>
        <div><label class="block text-sm font-medium mb-1">Phone *</label><input name="phone" value="{{ old('phone', $center->phone) }}" required class="w-full border rounded px-3 py-2"></div>
        <div><label class="block text-sm font-medium mb-1">Email *</label><input type="email" name="email" value="{{ old('email', $center->email) }}" required class="w-full border rounded px-3 py-2"></div>
        <div><label class="block text-sm font-medium mb-1">Address *</label><textarea name="address" required rows="3" class="w-full border rounded px-3 py-2">{{ old('address', $center->address) }}</textarea></div>
        <div class="flex items-center gap-2"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $center->is_active)) id="is_active"><label for="is_active">Active</label></div>
        @if($center->plain_password)<p class="text-sm text-gray-500">Stored password: <code>{{ $center->plain_password }}</code></p>@endif
        <div class="flex gap-3">
            <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded hover:bg-blue-700">Save</button>
            <a href="{{ route('admin.centers.index') }}" class="px-6 py-2 border rounded hover:bg-gray-50">Back</a>
        </div>
    </form>
    <form method="POST" action="{{ route('admin.centers.reset-password', $center) }}" class="bg-white rounded-lg border p-6 space-y-4">
        @csrf
        <h3 class="font-semibold">Reset Login Password</h3>
        <input type="password" name="password" placeholder="New password" required class="w-full border rounded px-3 py-2">
        <button type="submit" class="bg-gray-800 text-white px-4 py-2 rounded">Reset Password</button>
    </form>
</div>
@endsection
