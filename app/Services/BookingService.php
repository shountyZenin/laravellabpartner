<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\CollectionCenterTestPrice;
use App\Models\Test;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class BookingService
{
    public function create(User $user, array $data): Booking
    {
        $tests = Test::whereIn('id', $data['test_ids'])
            ->where('is_active', true)
            ->get();

        if ($tests->count() !== count($data['test_ids'])) {
            throw new \InvalidArgumentException('One or more selected tests are invalid.');
        }

        $prices = CollectionCenterTestPrice::where('collection_center_id', $user->collection_center_id)
            ->whereIn('test_id', $data['test_ids'])
            ->get()
            ->keyBy('test_id');

        $items = $tests->map(function ($test) use ($prices) {
            $price = $prices->get($test->id);
            if (! $price) {
                throw new \InvalidArgumentException("Price not set for: {$test->test_name}");
            }

            return [
                'test_id' => $test->id,
                'test_name' => $test->test_name,
                'mrp' => $test->mrp,
                'center_price' => $price->center_price,
                'line_amount' => $price->center_price,
                'sample_type_id' => $test->sample_type_id,
                'tube_type_id' => $test->tube_type_id,
                'tat_hours' => $test->tat_hours,
                'is_fasting_required' => $test->is_fasting_required,
            ];
        });

        return DB::transaction(function () use ($user, $data, $items) {
            $booking = Booking::create([
                'booking_no' => $this->generateBookingNo(),
                'collection_center_id' => $user->collection_center_id,
                'patient_name' => $data['patient_name'],
                'patient_age' => $data['patient_age'],
                'patient_gender' => $data['patient_gender'],
                'patient_phone' => $data['patient_phone'] ?? null,
                'referred_by' => $data['referred_by'] ?? null,
                'notes' => $data['notes'] ?? null,
                'status' => BookingStatus::Pending,
                'total_amount' => $items->sum('line_amount'),
                'booked_at' => now(),
            ]);

            $booking->items()->createMany($items->toArray());

            return $booking;
        });
    }

    public function updateStatus(Booking $booking, BookingStatus $newStatus): void
    {
        if (! $booking->status->canTransitionTo($newStatus)) {
            throw new \InvalidArgumentException(
                "Cannot change status from {$booking->status->label()} to {$newStatus->label()}."
            );
        }

        $updates = ['status' => $newStatus];

        if ($newStatus === BookingStatus::Collected && ! $booking->collected_at) {
            $updates['collected_at'] = now();
        }

        $booking->update($updates);
    }

    private function generateBookingNo(): string
    {
        $lastId = DB::table('bookings')->max('id') ?? 0;

        return 'MY-'.(10000 + $lastId + 1);
    }
}
