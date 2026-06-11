<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateTestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'test_name' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'exists:categories,id'],
            'mrp' => ['required', 'numeric', 'min:0'],
            'sample_type_id' => ['required', 'exists:sample_types,id'],
            'tube_type_id' => ['required', 'exists:tube_types,id'],
            'is_fasting_required' => ['boolean'],
            'tat_hours' => ['required', 'integer', 'min:1'],
            'is_active' => ['boolean'],
        ];
    }
}
