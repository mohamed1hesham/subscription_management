<?php

namespace App\Modules\Subscriptions\Http\Requests;

use App\Shared\Enums\Currency;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSubscriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'plan_id' => ['required', 'integer', 'exists:plans,id'],
            'currency' => ['required', 'string', Rule::enum(Currency::class)],
        ];
    }
}
