<?php

namespace App\Http\Requests\Profile;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('name'))) {
            $this->merge(['name' => trim($this->input('name'))]);
        }
        if (is_string($this->input('email'))) {
            $this->merge(['email' => strtolower(trim($this->input('email')))]);
        } if (is_string($this->input('username'))) {
            $this->merge(['username' => strtolower(trim($this->input('username')))]);
        }
    }

    public function rules(): array
    {
        return ['name' => ['sometimes', 'required', 'string', 'max:255'], 'username' => ['sometimes', 'nullable', 'regex:/^[a-z0-9_]{3,30}$/', Rule::unique('user_profiles', 'username')->ignore($this->user()->profile?->id)], 'email' => ['sometimes', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->user()->id)], 'bio' => ['sometimes', 'nullable', 'string', 'max:150'], 'location' => ['sometimes', 'nullable', 'string', 'max:120'], 'preferred_ride_type' => ['sometimes', 'nullable', Rule::in(['commute', 'leisure', 'fitness', 'nature_tour'])], 'avatar' => [$this->isMethod('POST') ? 'required' : 'sometimes', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240', 'dimensions:ratio=1/1,max_width=4096,max_height=4096']];
    }
}
