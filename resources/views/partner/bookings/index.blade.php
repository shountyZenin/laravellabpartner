@extends('layouts.app')
@section('title', 'My Orders')
@section('subtitle', 'Track and manage your lab bookings')
@section('content')
<div class="page-header">
    <div></div>
    @can('bookings.create')
    <a href="{{ route('partner.bookings.create') }}" class="btn-primary">New Order</a>
    @endcan
</div>

<form method="GET" class="filter-bar">
    <select name="status" class="!w-auto min-w-[180px]" onchange="this.form.submit()">
        <option value="">All statuses</option>
        @foreach(['pending','collected','in_lab','reported','cancelled'] as $s)
        <option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst(str_replace('_',' ',$s)) }}</option>
        @endforeach
    </select>
</form>

<div class="table-card overflow-hidden">
    <table>
        <thead>
            <tr>
                <th>Booking #</th>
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
                <td>{{ $booking->patient_name }}</td>
                <td><x-status-badge :status="$booking->status" /></td>
                <td class="text-right font-medium">₹{{ number_format($booking->total_amount, 2) }}</td>
                <td class="text-slate-500">{{ $booking->booked_at->format('d M Y') }}</td>
                <td class="text-right">
                    <a href="{{ route('partner.bookings.show', $booking) }}" class="link-primary">View</a>
                </td>
            </tr>
            @empty
            <tr><td colspan="6" class="empty-state">No bookings found.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $bookings->links() }}</div>
@endsection
