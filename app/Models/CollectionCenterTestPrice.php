<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CollectionCenterTestPrice extends Model
{
    protected $fillable = [
        'collection_center_id',
        'test_id',
        'center_price',
    ];

    protected function casts(): array
    {
        return ['center_price' => 'decimal:2'];
    }

    public function center(): BelongsTo
    {
        return $this->belongsTo(CollectionCenter::class, 'collection_center_id');
    }

    public function test(): BelongsTo
    {
        return $this->belongsTo(Test::class);
    }
}
