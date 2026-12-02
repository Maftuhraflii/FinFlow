<?php

namespace App\Http\Requests;

use App\Models\SavingsContribution;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SavingsContributionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(array_keys(SavingsContribution::TYPES))],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:999999999999.99'],
            'contribution_date' => ['required', 'date'],
            'account_id' => ['nullable', 'integer', 'exists:accounts,id'],
            'create_transfer' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}
