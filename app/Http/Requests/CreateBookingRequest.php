<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'patient_name' => ['required', 'string', 'max:255'],
            'patient_age' => ['required', 'integer', 'min:0', 'max:150'],
            'patient_gender' => ['required', Rule::in(['M', 'F', 'O'])],
            'patient_phone' => ['nullable', 'string', 'max:20'],
            'referred_by' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'test_ids' => ['required', 'array', 'min:1'],
            'test_ids.*' => ['integer', 'exists:tests,id'],
        ];
    }
}
