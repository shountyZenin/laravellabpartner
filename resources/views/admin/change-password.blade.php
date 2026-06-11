@extends('layouts.app')
@section('title', 'Change Password')
@section('content')
<div class="max-w-md">
    <h2 class="text-xl font-bold mb-6">Change Password</h2>
    <form method="POST" action="{{ route('admin.change-password.update') }}" class="bg-white rounded-lg border p-6 space-y-4">
        @csrf
        <div>
            <label class="block text-sm font-medium mb-1">Current Password</label>
            <input type="password" name="current_password" required class="w-full border rounded px-3 py-2">
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">New Password</label>
            <input type="password" name="password" required class="w-full border rounded px-3 py-2">
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Confirm New Password</label>
            <input type="password" name="password_confirmation" required class="w-full border rounded px-3 py-2">
        </div>
        <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded hover:bg-blue-700">Update Password</button>
    </form>
</div>
@endsection
