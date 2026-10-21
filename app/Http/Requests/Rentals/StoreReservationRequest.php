<?php

namespace App\Http\Requests\Rentals;

use Illuminate\Foundation\Http\FormRequest;

class StoreReservationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['client_request_id' => ['required', 'uuid'], 'quote_id' => ['required', 'integer', 'exists:rental_quotes,id'], 'rider' => ['required', 'array'], 'rider.name' => ['required', 'string', 'max:255'], 'rider.email' => ['required', 'email', 'max:255'], 'rider.phone' => ['bail', 'required', 'string', 'max:16', 'regex:/^\+[1-9][0-9]{7,14}$/']];
    }

    public function messages(): array
    {
        return [
            'rider.phone.required' => 'Phone number is required.',
            'rider.phone.regex' => 'Enter a valid phone number with country code (e.g. +94771234567).',
        ];
    }
}
