@extends('layouts.app')
@section('title', 'My Profile')
@section('content')
<h2 class="text-xl font-bold mb-6">Collection Center Profile</h2>
<div class="bg-white rounded-lg border p-6 max-w-xl">
    <dl class="space-y-4 text-sm">
        <div><dt class="text-gray-500">Center Name</dt><dd class="font-medium text-lg">{{ $center->center_name }}</dd></div>
        <div><dt class="text-gray-500">Owner</dt><dd>{{ $center->owner_name }}</dd></div>
        <div><dt class="text-gray-500">Email</dt><dd>{{ $center->email }}</dd></div>
        <div><dt class="text-gray-500">Phone</dt><dd>{{ $center->phone }}</dd></div>
        <div><dt class="text-gray-500">Address</dt><dd>{{ $center->address }}</dd></div>
        <div><dt class="text-gray-500">Status</dt><dd>{{ $center->is_active ? 'Active' : 'Inactive' }}</dd></div>
    </dl>
</div>
@endsection
