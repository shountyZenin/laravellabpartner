<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Enums\Gender;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Booking extends Model
{
    protected $fillable = [
        'booking_no',
        'collection_center_id',
        'patient_name',
        'patient_age',
        'patient_gender',
        'patient_phone',
        'referred_by',
        'status',
        'total_amount',
        'booked_at',
        'collected_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'patient_gender' => Gender::class,
            'status' => BookingStatus::class,
            'booked_at' => 'datetime',
            'collected_at' => 'datetime',
            'total_amount' => 'decimal:2',
        ];
    }

    public function center(): BelongsTo
    {
        return $this->belongsTo(CollectionCenter::class, 'collection_center_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(BookingItem::class);
    }
}
