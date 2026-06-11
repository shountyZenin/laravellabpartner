<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCenterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $centerId = $this->route('center')->id;

        return [
            'center_name' => ['required', 'string', 'max:255'],
            'owner_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20'],
            'email' => [
                'required', 'email', 'max:191',
                Rule::unique('collection_centers', 'email')->ignore($centerId),
            ],
            'address' => ['required', 'string'],
            'is_active' => ['boolean'],
        ];
    }
}
