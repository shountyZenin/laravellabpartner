<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTestPricesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'prices' => ['required', 'array'],
            'prices.*.test_id' => ['required', 'integer', 'exists:tests,id'],
            'prices.*.center_price' => ['required', 'numeric', 'min:0'],
        ];
    }
}
