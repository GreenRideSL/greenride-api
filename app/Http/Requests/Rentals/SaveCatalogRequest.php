<?php

namespace App\Http\Requests\Rentals;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;

abstract class SaveCatalogRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('payload')) {
            $payload = json_decode($this->input('payload'), true);
            if (! is_array($payload) || array_is_list($payload)) {
                throw ValidationException::withMessages(['payload' => 'Invalid form data.']);
            }
            $this->merge($payload);
        }
        foreach (['name', 'address', 'phone', 'public_id', 'description'] as $field) {
            if (is_string($this->input($field))) $this->merge([$field => trim($this->input($field))]);
        }
    }

    protected function imageRules(): array
    {
        return [
            'image_urls' => ['sometimes', 'array', 'max:8'],
            'image_urls.*' => ['string', 'url:http,https', 'max:2048'],
            'images' => ['sometimes', 'array', 'max:8'],
            'images.*' => ['file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:ratio=16/9,max_width=4096,max_height=4096'],
            'owner_id' => ['prohibited'],
            'shop_id' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return ['images.*.dimensions' => 'Please crop your photo to landscape (16:9), at most 4096 pixels wide and high.'];
    }
}
