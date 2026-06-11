<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingItem extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'booking_id',
        'test_id',
        'test_name',
        'mrp',
        'center_price',
        'line_amount',
        'sample_type_id',
        'tube_type_id',
        'tat_hours',
        'is_fasting_required',
    ];

    protected function casts(): array
    {
        return [
            'mrp' => 'decimal:2',
            'center_price' => 'decimal:2',
            'line_amount' => 'decimal:2',
            'is_fasting_required' => 'boolean',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function test(): BelongsTo
    {
        return $this->belongsTo(Test::class);
    }
}
