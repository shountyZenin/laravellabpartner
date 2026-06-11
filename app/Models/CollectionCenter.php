<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CollectionCenter extends Model
{
    protected $fillable = [
        'center_name',
        'owner_name',
        'phone',
        'email',
        'address',
        'plain_password',
        'is_active',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function testPrices(): HasMany
    {
        return $this->hasMany(CollectionCenterTestPrice::class);
    }
}
