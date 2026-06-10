<?php

namespace App\Http\Requests\Customer;

use App\Support\Constants\CustomerTier;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCustomerTierRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tier' => ['required', Rule::in(CustomerTier::values())],
        ];
    }
}
