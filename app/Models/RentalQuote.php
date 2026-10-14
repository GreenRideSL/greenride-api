<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RentalQuote extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'expires_at' => 'datetime', 'used' => 'boolean'];

    public function bike(): BelongsTo
    {
        return $this->belongsTo(RentalBike::class, 'bike_id');
    }
}
