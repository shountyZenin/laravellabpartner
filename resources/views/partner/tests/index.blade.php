@extends('layouts.app')
@section('title', 'Test Catalog')
@section('content')
<h2 class="text-xl font-bold mb-6">Test Catalog</h2>
<div class="bg-white rounded-lg border overflow-hidden">
    <table class="w-full text-sm">
        <thead class="bg-gray-50 border-b">
            <tr>
                <th class="text-left p-3">Test</th>
                <th class="text-left p-3">Category</th>
                <th class="text-left p-3">TAT</th>
                <th class="text-right p-3">Your Price</th>
                <th class="text-right p-3">MRP</th>
            </tr>
        </thead>
        <tbody>
            @forelse($tests as $test)
            <tr class="border-b">
                <td class="p-3 font-medium">{{ $test->test_name }} @if($test->is_fasting_required)<span class="text-orange-500 text-xs">(Fasting)</span>@endif</td>
                <td class="p-3">{{ $test->category->name }}</td>
                <td class="p-3">{{ $test->tat_hours }}h</td>
                <td class="p-3 text-right font-semibold text-blue-700">₹{{ number_format($test->centerPrices->first()->center_price, 2) }}</td>
                <td class="p-3 text-right text-gray-400 line-through">₹{{ number_format($test->mrp, 2) }}</td>
            </tr>
            @empty
            <tr><td colspan="5" class="p-6 text-center text-gray-500">No tests available.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
