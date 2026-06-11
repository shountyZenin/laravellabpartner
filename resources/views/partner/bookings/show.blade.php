@extends('layouts.app')
@section('title', $booking->booking_no)
@section('content')
<div class="max-w-3xl">
    <div class="flex justify-between items-start mb-6">
        <div>
            <h2 class="text-xl font-bold">{{ $booking->booking_no }}</h2>
            <p class="text-gray-500 text-sm">Booked {{ $booking->booked_at->format('d M Y, H:i') }}</p>
        </div>
        <x-status-badge :status="$booking->status" />
    </div>
    <div class="bg-white rounded-lg border p-6 mb-6">
        <h3 class="font-semibold mb-3">Patient</h3>
        <dl class="grid grid-cols-2 gap-3 text-sm">
            <div><dt class="text-gray-500">Name</dt><dd class="font-medium">{{ $booking->patient_name }}</dd></div>
            <div><dt class="text-gray-500">Age / Gender</dt><dd class="font-medium">{{ $booking->patient_age }} / {{ $booking->patient_gender->label() }}</dd></div>
            <div><dt class="text-gray-500">Phone</dt><dd>{{ $booking->patient_phone ?? '—' }}</dd></div>
            <div><dt class="text-gray-500">Referred By</dt><dd>{{ $booking->referred_by ?? '—' }}</dd></div>
        </dl>
    </div>
    <div class="bg-white rounded-lg border p-6 mb-6">
        <h3 class="font-semibold mb-3">Tests</h3>
        <table class="w-full text-sm">
            <thead class="border-b"><tr><th class="text-left py-2">Test</th><th class="text-right py-2">Price</th></tr></thead>
            <tbody>
                @foreach($booking->items as $item)
                <tr class="border-b"><td class="py-2">{{ $item->test_name }}</td><td class="py-2 text-right">₹{{ number_format($item->line_amount, 2) }}</td></tr>
                @endforeach
                <tr><td class="py-2 font-bold">Total</td><td class="py-2 text-right font-bold">₹{{ number_format($booking->total_amount, 2) }}</td></tr>
            </tbody>
        </table>
    </div>
    <div class="flex gap-3">
        @if($booking->status === \App\Enums\BookingStatus::Pending)
        @can('bookings.update_own')
        <form method="POST" action="{{ route('partner.bookings.collect', $booking) }}">@csrf<button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">Mark Collected</button></form>
        @endcan
        @endif
        @if($booking->status !== \App\Enums\BookingStatus::Reported && $booking->status !== \App\Enums\BookingStatus::Cancelled)
        @can('bookings.cancel_own')
        <form method="POST" action="{{ route('partner.bookings.cancel', $booking) }}" onsubmit="return confirm('Cancel this booking?')">@csrf<button type="submit" class="border border-red-300 text-red-600 px-4 py-2 rounded hover:bg-red-50">Cancel Booking</button></form>
        @endcan
        @endif
        <a href="{{ route('partner.bookings.index') }}" class="px-4 py-2 border rounded hover:bg-gray-50">Back</a>
    </div>
</div>
@endsection
