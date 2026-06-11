@extends('layouts.app')
@section('title', 'All Bookings')
@section('subtitle', 'Search and manage lab orders across all centers')
@section('content')
<form method="GET" class="filter-bar">
    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search booking or patient..." class="!w-auto min-w-[200px] flex-1">
    <select name="status" class="!w-auto min-w-[160px]">
        <option value="">All statuses</option>
        @foreach(['pending','collected','in_lab','reported','cancelled'] as $s)
        <option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst(str_replace('_',' ',$s)) }}</option>
        @endforeach
    </select>
    <button type="submit" class="btn-primary">Apply filters</button>
</form>

<div class="table-card overflow-x-auto">
    <table class="min-w-[800px]">
        <thead>
            <tr>
                <th>Booking #</th>
                <th>Center</th>
                <th>Patient</th>
                <th>Status</th>
                <th class="text-right">Amount</th>
                <th>Booked</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @forelse($bookings as $booking)
            <tr>
                <td class="font-semibold text-slate-900">{{ $booking->booking_no }}</td>
                <td>{{ $booking->center->center_name }}</td>
                <td>{{ $booking->patient_name }}</td>
                <td><x-status-badge :status="$booking->status" /></td>
                <td class="text-right font-medium">₹{{ number_format($booking->total_amount, 2) }}</td>
                <td class="text-slate-500">{{ $booking->booked_at->format('d M Y') }}</td>
                <td class="text-right"><a href="{{ route('admin.bookings.show', $booking) }}" class="link-primary">View</a></td>
            </tr>
            @empty
            <tr><td colspan="7" class="empty-state">No bookings found.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $bookings->links() }}</div>
@endsection
