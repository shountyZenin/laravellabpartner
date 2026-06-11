<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MasterNameRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $table = $this->route()->getName();
        $tableMap = [
            'admin.categories.store' => 'categories',
            'admin.categories.update' => 'categories',
            'admin.sample-types.store' => 'sample_types',
            'admin.sample-types.update' => 'sample_types',
            'admin.tube-types.store' => 'tube_types',
            'admin.tube-types.update' => 'tube_types',
        ];

        $dbTable = $tableMap[$table] ?? 'categories';
        $ignoreId = $this->route('category')?->id
            ?? $this->route('sample_type')?->id
            ?? $this->route('tube_type')?->id;

        return [
            'name' => [
                'required', 'string', 'max:191',
                Rule::unique($dbTable, 'name')->ignore($ignoreId),
            ],
        ];
    }
}
