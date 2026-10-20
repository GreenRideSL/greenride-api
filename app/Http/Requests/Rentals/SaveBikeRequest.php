<?php

namespace App\Http\Requests\Rentals;

use Illuminate\Validation\Rule;

class SaveBikeRequest extends SaveCatalogRequest
{
    public function rules(): array
    {
        return $this->imageRules() + [
            'name' => ['required', 'string', 'max:255'],
            'public_id' => ['nullable', 'string', 'max:40', Rule::unique('rental_bikes')->ignore($this->route('bike')?->id)],
            'type' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:5000'],
            'stock_quantity' => ['required', 'integer', 'between:0,10000'],
            'hourly_rate_minor' => ['required', 'integer', 'between:0,100000000'],
            'currency' => ['sometimes', 'string', 'size:3', 'regex:/^[A-Z]{3}$/'],
            'is_available' => ['required', 'boolean'],
            'features' => ['sometimes', 'array', 'max:30'],
            'features.*' => ['string', 'max:100'],
            'specs' => ['sometimes', 'array', 'max:30'],
            'specs.*.label' => ['required', 'string', 'max:100'],
            'specs.*.value' => ['required', 'string', 'max:255'],
            'specs.*.key' => ['sometimes', 'string', 'max:100'],
        ];
    }
}
