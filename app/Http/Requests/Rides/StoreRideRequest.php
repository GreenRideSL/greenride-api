<?php

namespace App\Http\Requests\Rides;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRideRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['client_ride_id' => ['required', 'uuid'],
            'purpose' => ['required', Rule::in(['replaced_trip', 'commute', 'fitness', 'leisure', 'nature_tour'])],
            'replaced_transport' => ['nullable', Rule::in(['car', 'motorcycle', 'tuk_tuk', 'bus'])],
            'started_at' => ['required', 'date'], 'ended_at' => ['required', 'date', 'after:started_at'],
            'distance_m' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'moving_seconds' => ['nullable', 'integer', 'min:0', 'max:604800'],
            'paused_seconds' => ['nullable', 'integer', 'min:0', 'max:604800'],
            'elevation_gain_m' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'route' => ['nullable', 'array', 'max:1000'],
            'route.*' => ['array', 'min:2', 'max:10000'],
            'route.*.*' => ['array', 'size:2'],
            'route.*.*.0' => ['required', 'numeric', 'between:-180,180'],
            'route.*.*.1' => ['required', 'numeric', 'between:-90,90']];
    }
}
