<?php

namespace App\Services\Transactions;

use App\Models\Account;
use App\Models\Category;
use App\Models\SavingsContribution;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class TransactionService
{
    public function __construct(
        private readonly TransactionStrategyResolver $strategyResolver
    ) {
    }

    public function buildFilteredQuery(User $user, array $filters = []): Builder
    {
        $query = Transaction::query()
            ->with(['category', 'account', 'destinationAccount'])
            ->forUser($user->id);

        if (!empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $query->where(function (Builder $q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%")
                    ->orWhere('payment_method', 'like', "%{$search}%")
                    ->orWhereHas('category', fn (Builder $c) => $c->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('account', fn (Builder $a) => $a->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('destinationAccount', fn (Builder $a) => $a->where('name', 'like', "%{$search}%"));
            });
        }

        if (!empty($filters['type']) && in_array($filters['type'], array_keys(Transaction::TYPES), true)) {
            $query->where('type', $filters['type']);
        }

        if (!empty($filters['category_id'])) {
            $query->where('category_id', (int) $filters['category_id']);
        }

        if (!empty($filters['account_id'])) {
            $accountId = (int) $filters['account_id'];
            $query->where(function (Builder $q) use ($accountId) {
                $q->where('account_id', $accountId)
                    ->orWhere('destination_account_id', $accountId);
            });
        }

        if (!empty($filters['date_from'])) {
            $query->whereDate('transaction_date', '>=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $query->whereDate('transaction_date', '<=', $filters['date_to']);
        }

        $sortBy = $filters['sort_by'] ?? 'transaction_date';
        $sortDir = strtolower((string) ($filters['sort_dir'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';

        if (!in_array($sortBy, ['transaction_date', 'amount', 'created_at'], true)) {
            $sortBy = 'transaction_date';
        }

        $query->orderBy($sortBy, $sortDir);
        if ($sortBy !== 'id') {
            $query->orderBy('id', 'desc');
        }

        return $query;
    }

    public function paginateForUser(User $user, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->buildFilteredQuery($user, $filters)
            ->paginate($perPage)
            ->withQueryString();
    }

    public function create(User $user, array $data, ?UploadedFile $attachment = null): Transaction
    {
        $normalized = $this->validateDomainRelations($user, $data);
        $newAttachmentPath = null;

        try {
            return DB::transaction(function () use ($user, $normalized, $attachment, &$newAttachmentPath) {
                if ($attachment) {
                    $newAttachmentPath = $this->storeAttachment($user, $attachment);
                    $normalized['attachment_path'] = $newAttachmentPath;
                }

                $normalized['user_id'] = $user->id;
                $transaction = Transaction::create($normalized);

                $strategy = $this->strategyResolver->resolve($transaction->type);
                $strategy->apply($transaction);

                return $transaction->load(['category', 'account', 'destinationAccount']);
            });
        } catch (Throwable $e) {
            // Jangan tinggalkan file yatim jika transaksi database gagal.
            if ($newAttachmentPath) {
                Storage::disk('public')->delete($newAttachmentPath);
            }

            throw $e;
        }
    }

    public function update(
        Transaction $transaction,
        array $data,
        ?UploadedFile $attachment = null,
        bool $removeAttachment = false
    ): Transaction {
        $user = $transaction->user;

        $newAttachmentPath = null;
        $oldAttachmentPaths = [];

        try {
            $result = DB::transaction(function () use (
                $transaction,
                $user,
                $data,
                $attachment,
                $removeAttachment,
                &$newAttachmentPath,
                &$oldAttachmentPaths
            ) {
                // Kunci baris transaksi agar dua update bersamaan tidak
                // melakukan revert saldo dua kali atau saling menimpa field.
                $locked = Transaction::query()
                    ->whereKey($transaction->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                // Dukung PATCH: field yang tidak dikirim memakai nilai terbaru
                // dari baris yang sudah dikunci.
                $merged = $this->mergeUpdateData($locked, $data);
                $normalized = $this->validateDomainRelations($user, $merged);

                $oldStrategy = $this->strategyResolver->resolve($locked->type);
                $oldStrategy->revert($locked);

                $oldAttachmentPath = $locked->attachment_path;

                if ($removeAttachment && $oldAttachmentPath) {
                    $normalized['attachment_path'] = null;
                    $oldAttachmentPaths[] = $oldAttachmentPath;
                }

                if ($attachment) {
                    $newAttachmentPath = $this->storeAttachment($user, $attachment);
                    $normalized['attachment_path'] = $newAttachmentPath;

                    if ($oldAttachmentPath && !in_array($oldAttachmentPath, $oldAttachmentPaths, true)) {
                        $oldAttachmentPaths[] = $oldAttachmentPath;
                    }
                }

                $locked->update($normalized);
                $locked->refresh();

                $newStrategy = $this->strategyResolver->resolve($locked->type);
                $newStrategy->apply($locked);

                return $locked->load(['category', 'account', 'destinationAccount']);
            });
        } catch (Throwable $e) {
            if ($newAttachmentPath) {
                Storage::disk('public')->delete($newAttachmentPath);
            }

            throw $e;
        }

        // Hapus lampiran lama hanya setelah transaksi database sukses.
        foreach (array_unique($oldAttachmentPaths) as $path) {
            Storage::disk('public')->delete($path);
        }

        return $result;
    }

    public function delete(Transaction $transaction, bool $allowSavingsLinked = false): void
    {
        $attachmentPath = null;

        DB::transaction(function () use ($transaction, $allowSavingsLinked, &$attachmentPath) {
            // Kunci baris transaksi untuk mencegah double revert saat delete bersamaan.
            $locked = Transaction::query()
                ->whereKey($transaction->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (!$allowSavingsLinked && SavingsContribution::where('transaction_id', $locked->id)->exists()) {
                throw ValidationException::withMessages([
                    'transaction' => 'Transaksi ini terhubung dengan kontribusi tabungan. Hapus dari halaman Tabungan agar saldo target tetap sinkron.',
                ]);
            }

            $strategy = $this->strategyResolver->resolve($locked->type);
            $strategy->revert($locked);

            $attachmentPath = $locked->attachment_path;
            $locked->delete();
        });

        if ($attachmentPath) {
            Storage::disk('public')->delete($attachmentPath);
        }
    }

    /**
     * Gabungkan payload PATCH dengan nilai transaksi yang sudah tersimpan.
     */
    private function mergeUpdateData(Transaction $transaction, array $data): array
    {
        return array_merge([
            'title' => $transaction->title,
            'type' => $transaction->type,
            'amount' => $transaction->amount,
            'category_id' => $transaction->category_id,
            'account_id' => $transaction->account_id,
            'destination_account_id' => $transaction->destination_account_id,
            'transaction_date' => $transaction->transaction_date?->toDateString() ?? now()->toDateString(),
            'payment_method' => $transaction->payment_method,
            'notes' => $transaction->notes,
        ], $data);
    }

    private function validateDomainRelations(User $user, array $data): array
    {
        $type = $data['type'];
        $accountId = (int) $data['account_id'];

        $account = Account::forUser($user->id)->find($accountId);
        if (!$account) {
            throw ValidationException::withMessages([
                'account_id' => 'Rekening sumber tidak valid.',
            ]);
        }

        $destinationAccountId = null;
        $categoryId = null;

        if ($type === Transaction::TYPE_TRANSFER) {
            $destinationAccountId = isset($data['destination_account_id']) ? (int) $data['destination_account_id'] : 0;
            $destAccount = Account::forUser($user->id)->find($destinationAccountId);
            if (!$destAccount) {
                throw ValidationException::withMessages([
                    'destination_account_id' => 'Rekening tujuan tidak valid.',
                ]);
            }
            if ($destinationAccountId === $accountId) {
                throw ValidationException::withMessages([
                    'destination_account_id' => 'Rekening tujuan harus berbeda dengan rekening sumber.',
                ]);
            }
        } else {
            $categoryId = isset($data['category_id']) ? (int) $data['category_id'] : 0;
            $category = Category::forUser($user->id)
                ->where('type', $type)
                ->find($categoryId);
            if (!$category) {
                throw ValidationException::withMessages([
                    'category_id' => 'Kategori tidak sesuai dengan jenis transaksi atau tidak ditemukan.',
                ]);
            }
        }

        return [
            'title' => trim((string) $data['title']),
            'type' => $type,
            'amount' => round((float) $data['amount'], 2),
            'category_id' => $categoryId,
            'account_id' => $accountId,
            'destination_account_id' => $destinationAccountId,
            'transaction_date' => $data['transaction_date'],
            'payment_method' => $data['payment_method'] ?? null,
            'notes' => $data['notes'] ?? null,
        ];
    }

    private function storeAttachment(User $user, UploadedFile $file): string
    {
        return $file->store("attachments/{$user->id}", 'public');
    }
}
