<?php

namespace App\Http\Requests\Subscription;

use App\Enums\PlanSlug;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SwapPlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'plan_slug' => ['required', Rule::in(array_column(PlanSlug::cases(), 'value'))],
        ];
    }
}
