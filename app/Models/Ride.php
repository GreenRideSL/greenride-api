<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Ride extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = ['started_at' => 'datetime', 'ended_at' => 'datetime', 'distance_m' => 'integer', 'duration_seconds' => 'integer', 'moving_seconds' => 'integer', 'paused_seconds' => 'integer', 'average_speed_kmh' => 'float', 'estimated_co2_g' => 'integer', 'green_points' => 'integer'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function route(): HasOne
    {
        return $this->hasOne(RideRoute::class);
    }
}
