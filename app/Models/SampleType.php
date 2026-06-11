<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SampleType extends Model
{
    protected $fillable = ['name'];

    public function tests(): HasMany
    {
        return $this->hasMany(Test::class);
    }
}
