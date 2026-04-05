<?php

namespace App\Modules\Plans\Http\Requests;

use App\Shared\Enums\BillingCycle;
use App\Shared\Enums\Currency;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:255'],
            'billing_cycle' => ['sometimes', Rule::enum(BillingCycle::class)],
            'trial_days' => ['sometimes', 'integer', 'min:0', 'max:365'],
            'is_active' => ['sometimes', 'boolean'],
            'prices' => ['sometimes', 'array', 'min:1'],
            'prices.*.currency' => ['required_with:prices', 'string', Rule::enum(Currency::class)],
            'prices.*.amount' => ['required_with:prices', 'numeric', 'min:0'],
        ];
    }
}
