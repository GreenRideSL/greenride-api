<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RentalShop extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = ['hours' => 'array', 'facilities' => 'array', 'is_active' => 'boolean', 'latitude' => 'float', 'longitude' => 'float'];

    public function bikes(): HasMany
    {
        return $this->hasMany(RentalBike::class, 'shop_id');
    }
}
