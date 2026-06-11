@extends('layouts.app')
@section('title', 'Test Prices')
@section('content')
<div class="max-w-4xl">
    <h2 class="text-xl font-bold mb-2">Test Prices — {{ $center->center_name }}</h2>
    <p class="text-gray-500 text-sm mb-6">Set negotiated prices per test for this center.</p>
    <form method="POST" action="{{ route('admin.centers.prices.update', $center) }}">
        @csrf
        <div class="bg-white rounded-lg border overflow-hidden mb-4">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b">
                    <tr><th class="text-left p-3">Test</th><th class="text-left p-3">Category</th><th class="text-right p-3">MRP</th><th class="text-right p-3">Center Price</th></tr>
                </thead>
                <tbody>
                    @foreach($tests as $i => $test)
                    <tr class="border-b">
                        <td class="p-3">{{ $test->test_name }}<input type="hidden" name="prices[{{ $i }}][test_id]" value="{{ $test->id }}"></td>
                        <td class="p-3">{{ $test->category->name }}</td>
                        <td class="p-3 text-right text-gray-500">₹{{ number_format($test->mrp, 2) }}</td>
                        <td class="p-3 text-right"><input type="number" step="0.01" min="0" name="prices[{{ $i }}][center_price]" value="{{ old('prices.'.$i.'.center_price', $test->centerPrices->first()?->center_price) }}" class="border rounded px-2 py-1 w-28 text-right"></td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="flex gap-3">
            <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded hover:bg-blue-700">Save Prices</button>
            <a href="{{ route('admin.centers.index') }}" class="px-6 py-2 border rounded hover:bg-gray-50">Back</a>
        </div>
    </form>
</div>
@endsection
