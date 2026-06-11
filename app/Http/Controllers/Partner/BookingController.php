<?php

namespace App\Http\Controllers\Partner;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\CreateBookingRequest;
use App\Models\Booking;
use App\Models\Test;
use App\Services\BookingService;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    public function __construct(private BookingService $bookingService) {}

    public function index(Request $request)
    {
        $bookings = Booking::where('collection_center_id', auth()->user()->collection_center_id)
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->with('items')
            ->latest('booked_at')
            ->paginate(25);

        return view('partner.bookings.index', compact('bookings'));
    }

    public function create()
    {
        $tests = Test::where('is_active', true)
            ->whereHas('centerPrices', fn ($q) => $q->where('collection_center_id', auth()->user()->collection_center_id))
            ->with([
                'category',
                'centerPrices' => fn ($q) => $q->where('collection_center_id', auth()->user()->collection_center_id),
            ])
            ->get();

        return view('partner.bookings.create', compact('tests'));
    }

    public function store(CreateBookingRequest $request)
    {
        try {
            $booking = $this->bookingService->create(auth()->user(), $request->validated());

            return redirect()->route('partner.bookings.show', $booking)
                ->with('success', "Booking {$booking->booking_no} created successfully.");
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['error' => $e->getMessage()])->withInput();
        }
    }

    public function show(Booking $booking)
    {
        abort_if($booking->collection_center_id !== auth()->user()->collection_center_id, 403);

        $booking->load(['items.test', 'center']);

        return view('partner.bookings.show', compact('booking'));
    }

    public function markCollected(Booking $booking)
    {
        abort_if($booking->collection_center_id !== auth()->user()->collection_center_id, 403);

        try {
            $this->bookingService->updateStatus($booking, BookingStatus::Collected);
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }

        return back()->with('success', 'Booking marked as collected.');
    }

    public function cancel(Booking $booking)
    {
        abort_if($booking->collection_center_id !== auth()->user()->collection_center_id, 403);

        if ($booking->status === BookingStatus::Reported) {
            return back()->withErrors(['error' => 'Reported bookings cannot be cancelled.']);
        }

        try {
            $this->bookingService->updateStatus($booking, BookingStatus::Cancelled);
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }

        return back()->with('success', 'Booking cancelled.');
    }
}
