<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RentalBike extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = ['image_urls' => 'array', 'features' => 'array', 'specs' => 'array', 'is_active' => 'boolean'];

    public function shop(): BelongsTo
    {
        return $this->belongsTo(RentalShop::class, 'shop_id');
    }
}
