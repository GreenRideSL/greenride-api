<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reservation extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'cancelled_at' => 'datetime', 'bike_snapshot' => 'array', 'shop_snapshot' => 'array', 'pricing_snapshot' => 'array'];

    public function bike(): BelongsTo
    {
        return $this->belongsTo(RentalBike::class, 'bike_id');
    }
}
