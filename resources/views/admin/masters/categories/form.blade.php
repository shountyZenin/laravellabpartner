@extends('layouts.app')
@section('title', $category->exists ? 'Edit Category' : 'Add Category')
@section('content')
<div class="max-w-md">
    <form method="POST" action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}" class="bg-white rounded-lg border p-6 space-y-4">
        @csrf @if($category->exists) @method('PUT') @endif
        <div><label class="block text-sm font-medium mb-1">Name</label><input name="name" value="{{ old('name', $category->name) }}" required class="w-full border rounded px-3 py-2"></div>
        <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded">Save</button>
        <a href="{{ route('admin.categories.index') }}" class="ml-2 px-6 py-2 border rounded">Cancel</a>
    </form>
</div>
@endsection
