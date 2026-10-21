<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reservation extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'cancelled_at' => 'datetime', 'paid_at' => 'datetime', 'collected_at' => 'datetime', 'completed_at' => 'datetime', 'bike_snapshot' => 'array', 'shop_snapshot' => 'array', 'pricing_snapshot' => 'array'];

    public function canCancel(): bool
    {
        return in_array($this->status, ['pending', 'confirmed'], true) && now()->lt($this->starts_at);
    }

    public function providerActions(): array
    {
        return match ($this->status) {
            'pending' => $this->starts_at->isFuture() ? ['confirm', 'reject', 'cancel'] : [],
            'confirmed' => $this->starts_at->isFuture() ? ['cancel'] : ($this->ends_at->isFuture() ? ['collect'] : []),
            'active' => ['complete'],
            default => [],
        };
    }

    public function bike(): BelongsTo
    {
        return $this->belongsTo(RentalBike::class, 'bike_id');
    }
}
