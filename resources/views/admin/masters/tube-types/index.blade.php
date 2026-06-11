@extends('layouts.app')
@section('title', 'Tube Types')
@section('content')
<div class="flex justify-between mb-6"><h2 class="text-xl font-bold">Tube Types</h2><a href="{{ route('admin.tube-types.create') }}" class="bg-blue-600 text-white px-4 py-2 rounded">Add</a></div>
<div class="bg-white rounded-lg border overflow-hidden">
    <table class="w-full text-sm">
        <thead class="bg-gray-50 border-b"><tr><th class="text-left p-3">Name</th><th class="text-left p-3">Tests</th><th class="p-3"></th></tr></thead>
        <tbody>
            @foreach($tubeTypes as $tubeType)
            <tr class="border-b"><td class="p-3">{{ $tubeType->name }}</td><td class="p-3">{{ $tubeType->tests_count }}</td>
            <td class="p-3 text-right"><a href="{{ route('admin.tube-types.edit', $tubeType) }}" class="text-blue-600">Edit</a>
            <form method="POST" action="{{ route('admin.tube-types.destroy', $tubeType) }}" class="inline" onsubmit="return confirm('Delete?')">@csrf @method('DELETE')<button class="text-red-600 ml-2">Delete</button></form></td></tr>
            @endforeach
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $tubeTypes->links() }}</div>
@endsection
