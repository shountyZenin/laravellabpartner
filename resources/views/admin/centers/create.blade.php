@extends('layouts.app')
@section('title', 'Add Collection Center')
@section('content')
<div class="max-w-xl">
    <h2 class="text-xl font-bold mb-6">Add Collection Center</h2>
    <form method="POST" action="{{ route('admin.centers.store') }}" class="bg-white rounded-lg border p-6 space-y-4">
        @csrf
        <div><label class="block text-sm font-medium mb-1">Center Name *</label><input name="center_name" value="{{ old('center_name') }}" required class="w-full border rounded px-3 py-2"></div>
        <div><label class="block text-sm font-medium mb-1">Owner Name *</label><input name="owner_name" value="{{ old('owner_name') }}" required class="w-full border rounded px-3 py-2"></div>
        <div><label class="block text-sm font-medium mb-1">Phone *</label><input name="phone" value="{{ old('phone') }}" required class="w-full border rounded px-3 py-2"></div>
        <div><label class="block text-sm font-medium mb-1">Email *</label><input type="email" name="email" value="{{ old('email') }}" required class="w-full border rounded px-3 py-2"></div>
        <div><label class="block text-sm font-medium mb-1">Address *</label><textarea name="address" required rows="3" class="w-full border rounded px-3 py-2">{{ old('address') }}</textarea></div>
        <div><label class="block text-sm font-medium mb-1">Login Password *</label><input type="password" name="password" required class="w-full border rounded px-3 py-2"></div>
        <div class="flex gap-3">
            <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded hover:bg-blue-700">Create</button>
            <a href="{{ route('admin.centers.index') }}" class="px-6 py-2 border rounded hover:bg-gray-50">Cancel</a>
        </div>
    </form>
</div>
@endsection
