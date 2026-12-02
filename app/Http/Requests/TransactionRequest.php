<?php

namespace App\Http\Requests;

use App\Models\Transaction;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        $type = $this->input('type');
        $isPatch = $this->isMethod('PATCH');

        // PATCH mendukung pembaruan sebagian. Nilai yang tidak dikirim akan
        // digabung dengan data transaksi lama oleh TransactionService.
        $required = $isPatch ? ['sometimes'] : ['required'];

        return [
            'title' => array_merge($required, ['string', 'max:150']),
            'type' => array_merge($isPatch ? ['sometimes'] : ['required'], [
                Rule::in(array_keys(Transaction::TYPES)),
            ]),
            'amount' => array_merge($isPatch ? ['sometimes'] : ['required'], [
                'numeric',
                'min:0.01',
                'max:999999999999.99',
            ]),
            'account_id' => array_merge($required, ['integer', 'exists:accounts,id']),
            'destination_account_id' => [
                Rule::requiredIf($type === Transaction::TYPE_TRANSFER),
                'nullable',
                'integer',
                'different:account_id',
                'exists:accounts,id',
            ],
            'category_id' => [
                Rule::requiredIf(in_array($type, [Transaction::TYPE_INCOME, Transaction::TYPE_EXPENSE], true)),
                'nullable',
                'integer',
                'exists:categories,id',
            ],
            'transaction_date' => array_merge($isPatch ? ['sometimes'] : ['required'], ['date']),
            'payment_method' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
            'remove_attachment' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Nama transaksi wajib diisi.',
            'amount.required' => 'Nominal transaksi wajib diisi.',
            'amount.min' => 'Nominal transaksi harus lebih dari 0.',
            'account_id.required' => 'Rekening sumber wajib dipilih.',
            'destination_account_id.required' => 'Rekening tujuan wajib dipilih untuk transfer.',
            'destination_account_id.different' => 'Rekening tujuan harus berbeda dengan rekening sumber.',
            'category_id.required' => 'Kategori wajib dipilih untuk pemasukan atau pengeluaran.',
            'transaction_date.required' => 'Tanggal transaksi wajib diisi.',
            'attachment.mimes' => 'Lampiran harus berupa file JPG, PNG, WEBP, atau PDF.',
            'attachment.max' => 'Ukuran lampiran maksimal 4 MB.',
        ];
    }
}
