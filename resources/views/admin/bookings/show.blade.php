@extends('layouts.app')
@section('title', $booking->booking_no)
@section('content')
<div class="max-w-3xl">
    <div class="flex justify-between items-start mb-6">
        <div>
            <h2 class="text-xl font-bold">{{ $booking->booking_no }}</h2>
            <p class="text-gray-500 text-sm">{{ $booking->center->center_name }} • {{ $booking->booked_at->format('d M Y, H:i') }}</p>
        </div>
        <x-status-badge :status="$booking->status" />
    </div>
    <div class="bg-white rounded-lg border p-6 mb-6">
        <h3 class="font-semibold mb-3">Patient</h3>
        <dl class="grid grid-cols-2 gap-3 text-sm">
            <div><dt class="text-gray-500">Name</dt><dd class="font-medium">{{ $booking->patient_name }}</dd></div>
            <div><dt class="text-gray-500">Age / Gender</dt><dd>{{ $booking->patient_age }} / {{ $booking->patient_gender->label() }}</dd></div>
            <div><dt class="text-gray-500">Phone</dt><dd>{{ $booking->patient_phone ?? '—' }}</dd></div>
            <div><dt class="text-gray-500">Referred By</dt><dd>{{ $booking->referred_by ?? '—' }}</dd></div>
        </dl>
    </div>
    <div class="bg-white rounded-lg border p-6 mb-6">
        <h3 class="font-semibold mb-3">Tests</h3>
        <table class="w-full text-sm">
            @foreach($booking->items as $item)
            <tr class="border-b"><td class="py-2">{{ $item->test_name }}</td><td class="py-2 text-right">₹{{ number_format($item->line_amount, 2) }}</td></tr>
            @endforeach
            <tr><td class="py-2 font-bold">Total</td><td class="py-2 text-right font-bold">₹{{ number_format($booking->total_amount, 2) }}</td></tr>
        </table>
    </div>
    @if($booking->status !== \App\Enums\BookingStatus::Reported && $booking->status !== \App\Enums\BookingStatus::Cancelled)
    <div class="bg-white rounded-lg border p-6 mb-6">
        <h3 class="font-semibold mb-3">Update Status</h3>
        <form method="POST" action="{{ route('admin.bookings.status', $booking) }}" class="flex gap-3 items-end">
            @csrf
            <div>
                <select name="status" class="border rounded px-3 py-2">
                    @foreach(\App\Enums\BookingStatus::cases() as $status)
                        @if($booking->status->canTransitionTo($status))
                        <option value="{{ $status->value }}">{{ $status->label() }}</option>
                        @endif
                    @endforeach
                </select>
            </div>
            <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">Update</button>
        </form>
    </div>
    @endif
    <a href="{{ route('admin.bookings.index') }}" class="px-4 py-2 border rounded hover:bg-gray-50">Back</a>
</div>
@endsection
