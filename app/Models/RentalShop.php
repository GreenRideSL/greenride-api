<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class RentalShop extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = ['hours' => 'array', 'facilities' => 'array', 'image_urls' => 'array', 'accepting_rentals' => 'boolean', 'is_published' => 'boolean', 'is_active' => 'boolean', 'latitude' => 'float', 'longitude' => 'float', 'rating_average' => 'float'];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function todayHours(): array
    {
        $now = Carbon::now($this->timezone);
        return $this->hours[strtolower($now->englishDayOfWeek)] ?? [];
    }

    public function isOpen(): bool
    {
        if (! $this->is_active || ! $this->accepting_rentals) return false;
        $now = Carbon::now($this->timezone)->format('H:i');
        foreach ($this->todayHours() as $slot) {
            $open = $slot['open'] ?? '';
            $close = $slot['close'] ?? '';
            if ($open < $close ? $now >= $open && $now < $close : $now >= $open || $now < $close) return true;
        }
        return false;
    }

    public function bikes(): HasMany
    {
        return $this->hasMany(RentalBike::class, 'shop_id');
    }
}
