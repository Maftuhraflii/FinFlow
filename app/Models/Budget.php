<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Budget extends Model
{
    use HasFactory, BelongsToUser;

    public const PERIOD_TYPES = [
        'monthly' => 'Bulanan',
        'weekly' => 'Mingguan',
        'yearly' => 'Tahunan',
        'custom' => 'Kustom',
    ];

    protected $fillable = [
        'user_id',
        'category_id',
        'amount',
        'period_type',
        'month',
        'year',
        'start_date',
        'end_date',
        'notes',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'start_date' => 'date',
        'end_date' => 'date',
        'month' => 'integer',
        'year' => 'integer',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function getPeriodLabelAttribute(): string
    {
        return self::PERIOD_TYPES[$this->period_type] ?? ucfirst($this->period_type);
    }
}
