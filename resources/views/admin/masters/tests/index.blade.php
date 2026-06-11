@extends('layouts.app')
@section('title', 'Tests')
@section('content')
<div class="flex justify-between mb-6"><h2 class="text-xl font-bold">Tests</h2><a href="{{ route('admin.tests.create') }}" class="bg-blue-600 text-white px-4 py-2 rounded">Add Test</a></div>
<div class="bg-white rounded-lg border overflow-x-auto">
    <table class="w-full text-sm min-w-[700px]">
        <thead class="bg-gray-50 border-b"><tr><th class="text-left p-3">Test</th><th class="text-left p-3">Category</th><th class="text-right p-3">MRP</th><th class="text-left p-3">TAT</th><th class="text-left p-3">Active</th><th class="p-3"></th></tr></thead>
        <tbody>
            @foreach($tests as $test)
            <tr class="border-b">
                <td class="p-3 font-medium">{{ $test->test_name }}</td>
                <td class="p-3">{{ $test->category->name }}</td>
                <td class="p-3 text-right">₹{{ number_format($test->mrp, 2) }}</td>
                <td class="p-3">{{ $test->tat_hours }}h</td>
                <td class="p-3">{{ $test->is_active ? 'Yes' : 'No' }}</td>
                <td class="p-3 text-right">
                    <a href="{{ route('admin.tests.edit', $test) }}" class="text-blue-600">Edit</a>
                    @if($test->is_active)
                    <form method="POST" action="{{ route('admin.tests.destroy', $test) }}" class="inline" onsubmit="return confirm('Deactivate?')">@csrf @method('DELETE')<button class="text-red-600 ml-2">Deactivate</button></form>
                    @endif
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $tests->links() }}</div>
@endsection
