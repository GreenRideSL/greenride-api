<?php

namespace App\Http\Requests\Goals;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreGoalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['client_goal_id' => ['nullable', 'uuid'], 'type' => ['required', Rule::in(['distance', 'rides', 'duration', 'active_days', 'co2'])], 'target' => ['required', 'integer', 'min:1', 'max:100000000'], 'period' => ['required', Rule::in(['weekly', 'monthly'])]];
    }
}
