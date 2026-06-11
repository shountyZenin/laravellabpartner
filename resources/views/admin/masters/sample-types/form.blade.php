@extends('layouts.app')
@section('title', $sampleType->exists ? 'Edit Sample Type' : 'Add Sample Type')
@section('content')
<div class="max-w-md">
    <form method="POST" action="{{ $sampleType->exists ? route('admin.sample-types.update', $sampleType) : route('admin.sample-types.store') }}" class="bg-white rounded-lg border p-6 space-y-4">
        @csrf @if($sampleType->exists) @method('PUT') @endif
        <div><label class="block text-sm font-medium mb-1">Name</label><input name="name" value="{{ old('name', $sampleType->name) }}" required class="w-full border rounded px-3 py-2"></div>
        <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded">Save</button>
        <a href="{{ route('admin.sample-types.index') }}" class="ml-2 px-6 py-2 border rounded">Cancel</a>
    </form>
</div>
@endsection
