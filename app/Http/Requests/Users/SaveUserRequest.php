<?php

namespace App\Http\Requests\Users;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class SaveUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    protected function prepareForValidation(): void
    {
        $normalized = [];
        foreach (['name', 'email'] as $field) {
            if (is_string($this->input($field))) {
                $normalized[$field] = trim($this->input($field));
            }
        }
        if (isset($normalized['email'])) {
            $normalized['email'] = strtolower($normalized['email']);
        }
        $this->merge($normalized);
    }

    public function rules(): array
    {
        $creating = $this->route('user') === null;

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($this->route('user'))],
            'role' => $creating ? ['required', Rule::in([User::ROLE_RIDER, User::ROLE_PROVIDER])] : ['prohibited'],
            'password' => $creating ? ['bail', 'required', 'string', 'confirmed', 'regex:/\A[^\x00]{1,72}\z/', Password::min(12)->mixedCase()->numbers()->symbols()] : ['prohibited'],
            'password_confirmation' => $creating ? ['required', 'string'] : ['prohibited'],
            'avatar' => ['sometimes', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240', 'dimensions:ratio=1/1,max_width=4096,max_height=4096'],
        ];
    }

    public function messages(): array
    {
        return [
            'avatar.dimensions' => 'Please upload a square photo (1:1 ratio), at most 4096 × 4096 pixels.',
            'password.regex' => 'The password must not contain null bytes or exceed 72 bytes.',
        ];
    }
}
