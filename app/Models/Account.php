<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Account extends Model
{
    use HasFactory, BelongsToUser;

    public const TYPES = [
        'cash' => 'Tunai (Cash)',
        'bank' => 'Rekening Bank',
        'ewallet' => 'E-Wallet',
        'investment' => 'Investasi',
        'other' => 'Lainnya',
    ];

    public const STATUSES = [
        'active' => 'Aktif',
        'inactive' => 'Nonaktif',
    ];

    protected $fillable = [
        'user_id',
        'name',
        'type',
        'initial_balance',
        'current_balance',
        'description',
        'status',
        'color',
        'icon',
    ];

    protected $casts = [
        'initial_balance' => 'decimal:2',
        'current_balance' => 'decimal:2',
    ];

    public function outgoingTransactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'account_id');
    }

    public function incomingTransfers(): HasMany
    {
        return $this->hasMany(Transaction::class, 'destination_account_id');
    }

    public function savingsGoals(): HasMany
    {
        return $this->hasMany(SavingsGoal::class);
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->type] ?? ucfirst($this->type);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    public function hasTransactions(): bool
    {
        return $this->outgoingTransactions()->exists() || $this->incomingTransfers()->exists();
    }
}
