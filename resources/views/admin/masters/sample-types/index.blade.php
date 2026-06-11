@extends('layouts.app')
@section('title', 'Sample Types')
@section('content')
<div class="flex justify-between mb-6"><h2 class="text-xl font-bold">Sample Types</h2><a href="{{ route('admin.sample-types.create') }}" class="bg-blue-600 text-white px-4 py-2 rounded">Add</a></div>
<div class="bg-white rounded-lg border overflow-hidden">
    <table class="w-full text-sm">
        <thead class="bg-gray-50 border-b"><tr><th class="text-left p-3">Name</th><th class="text-left p-3">Tests</th><th class="p-3"></th></tr></thead>
        <tbody>
            @foreach($sampleTypes as $sampleType)
            <tr class="border-b"><td class="p-3">{{ $sampleType->name }}</td><td class="p-3">{{ $sampleType->tests_count }}</td>
            <td class="p-3 text-right"><a href="{{ route('admin.sample-types.edit', $sampleType) }}" class="text-blue-600">Edit</a>
            <form method="POST" action="{{ route('admin.sample-types.destroy', $sampleType) }}" class="inline" onsubmit="return confirm('Delete?')">@csrf @method('DELETE')<button class="text-red-600 ml-2">Delete</button></form></td></tr>
            @endforeach
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $sampleTypes->links() }}</div>
@endsection
