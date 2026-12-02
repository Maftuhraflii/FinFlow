<?php

namespace App\Http\Requests;

use App\Models\Category;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        $isPatch = $this->isMethod('PATCH');
        $required = $isPatch ? ['sometimes'] : ['required'];

        return [
            'name' => array_merge($required, ['string', 'max:100']),
            'type' => array_merge($isPatch ? ['sometimes'] : ['required'], [
                Rule::in(array_keys(Category::TYPES)),
            ]),
            'color' => array_merge($isPatch ? ['sometimes'] : ['required'], [
                'string',
                'max:20',
            ]),
            'icon' => array_merge($isPatch ? ['sometimes'] : ['required'], [
                'string',
                'max:50',
            ]),
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama kategori wajib diisi.',
            'type.required' => 'Jenis kategori wajib dipilih.',
        ];
    }
}
