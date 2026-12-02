<?php

namespace App\Http\Requests;

use App\Models\Account;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AccountRequest extends FormRequest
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
                Rule::in(array_keys(Account::TYPES)),
            ]),
            'initial_balance' => array_merge($isPatch ? ['sometimes'] : ['required'], [
                'numeric',
                'min:-999999999999.99',
                'max:999999999999.99',
            ]),
            'description' => ['nullable', 'string', 'max:500'],
            'status' => array_merge($isPatch ? ['sometimes'] : ['required'], [
                Rule::in(array_keys(Account::STATUSES)),
            ]),
            'color' => ['nullable', 'string', 'max:20'],
            'icon' => ['nullable', 'string', 'max:50'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama rekening wajib diisi.',
            'type.required' => 'Jenis rekening wajib dipilih.',
            'initial_balance.required' => 'Saldo awal wajib diisi.',
        ];
    }
}
