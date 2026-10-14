<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RideRoute extends Model
{
    use HasFactory;

    protected $fillable = ['ride_id', 'segments'];

    protected $casts = ['segments' => 'array'];

    public function ride(): BelongsTo
    {
        return $this->belongsTo(Ride::class);
    }
}
