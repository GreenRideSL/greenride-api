<?php

namespace App\Http\Requests\Rentals;

use Illuminate\Validation\Rule;

class SaveShopRequest extends SaveCatalogRequest
{
    public function rules(): array
    {
        $shop = $this->route('shop') ?? $this->user()->rentalShop;
        return $this->imageRules() + [
            'name' => ['required', 'string', 'max:255'],
            'public_id' => ['nullable', 'string', 'max:40', Rule::unique('rental_shops')->ignore($shop?->id)],
            'address' => ['required', 'string', 'max:1000'],
            'phone' => ['nullable', 'string', 'max:40'],
            'description' => ['nullable', 'string', 'max:5000'],
            'location_code' => ['sometimes', 'string', 'max:100'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'timezone' => ['sometimes', 'timezone'],
            'currency' => ['sometimes', 'string', 'size:3', 'regex:/^[A-Z]{3}$/'],
            'hours' => ['required', 'array'],
            'hours.*' => ['array'],
            'hours.*.*.open' => ['required', 'date_format:H:i'],
            'hours.*.*.close' => ['required', 'date_format:H:i'],
            'facilities' => ['sometimes', 'array', 'max:30'],
            'facilities.*' => ['string', 'max:100'],
            'accepting_rentals' => ['required', 'boolean'],
        ];
    }
}
