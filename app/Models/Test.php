<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Test extends Model
{
    protected $fillable = [
        'test_name',
        'category_id',
        'mrp',
        'sample_type_id',
        'tube_type_id',
        'is_fasting_required',
        'tat_hours',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'mrp' => 'decimal:2',
            'is_fasting_required' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function sampleType(): BelongsTo
    {
        return $this->belongsTo(SampleType::class);
    }

    public function tubeType(): BelongsTo
    {
        return $this->belongsTo(TubeType::class);
    }

    public function centerPrices(): HasMany
    {
        return $this->hasMany(CollectionCenterTestPrice::class);
    }
}
