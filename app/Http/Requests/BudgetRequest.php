<?php

namespace App\Http\Requests;

use App\Models\Budget;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BudgetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        $periodType = $this->input('period_type', 'monthly');

        return [
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'amount' => ['required', 'numeric', 'min:1', 'max:999999999999.99'],
            'period_type' => ['required', Rule::in(array_keys(Budget::PERIOD_TYPES))],
            'month' => [Rule::requiredIf($periodType === 'monthly'), 'nullable', 'integer', 'min:1', 'max:12'],
            'year' => [Rule::requiredIf(in_array($periodType, ['monthly', 'yearly'], true)), 'nullable', 'integer', 'min:2000', 'max:2100'],
            'start_date' => [Rule::requiredIf(in_array($periodType, ['weekly', 'custom'], true)), 'nullable', 'date'],
            'end_date' => [Rule::requiredIf($periodType === 'custom'), 'nullable', 'date', 'after_or_equal:start_date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'category_id.required' => 'Kategori pengeluaran wajib dipilih.',
            'amount.required' => 'Nominal anggaran wajib diisi.',
            'amount.min' => 'Nominal anggaran minimal Rp 1.',
            'end_date.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
        ];
    }
}
