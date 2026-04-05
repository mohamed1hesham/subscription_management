<?php

namespace App\Modules\Plans\Http\Requests;

use App\Shared\Enums\BillingCycle;
use App\Shared\Enums\Currency;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'billing_cycle' => ['required', Rule::enum(BillingCycle::class)],
            'trial_days' => ['required', 'integer', 'min:0', 'max:365'],
            'prices' => ['required', 'array', 'min:1'],
            'prices.*.currency' => ['required', 'string', Rule::enum(Currency::class)],
            'prices.*.amount' => ['required', 'numeric', 'min:0'],
        ];
    }
}
