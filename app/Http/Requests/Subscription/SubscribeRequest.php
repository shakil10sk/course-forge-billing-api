<?php

namespace App\Http\Requests\Subscription;

use App\Enums\PlanSlug;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SubscribeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'plan_slug' => ['required', Rule::in(array_column(PlanSlug::cases(), 'value'))],
            'payment_method_id' => ['required', 'string', 'starts_with:pm_'],
            'coupon' => ['nullable', 'string', 'max:60'],
        ];
    }
}
