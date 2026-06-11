@extends('layouts.app')
@section('title', 'Categories')
@section('subtitle', 'Organize tests into categories')
@section('content')
<div class="page-header">
    <div></div>
    <a href="{{ route('admin.categories.create') }}" class="btn-primary">Add Category</a>
</div>

<div class="table-card overflow-hidden">
    <table>
        <thead>
            <tr>
                <th>Name</th>
                <th>Tests</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @foreach($categories as $category)
            <tr>
                <td class="font-semibold text-slate-900">{{ $category->name }}</td>
                <td class="text-slate-500">{{ $category->tests_count }}</td>
                <td class="space-x-3 text-right">
                    <a href="{{ route('admin.categories.edit', $category) }}" class="link-primary">Edit</a>
                    <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" class="inline" onsubmit="return confirm('Delete this category?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="text-sm font-medium text-red-600 hover:text-red-700">Delete</button>
                    </form>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $categories->links() }}</div>
@endsection
