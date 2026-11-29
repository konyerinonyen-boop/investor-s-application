<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvestmentAgreement extends Model
{
    protected $fillable = [
        'instrument_type',
        'instrument_id',
        'version',
        'title',
        'body',
        'content_hash',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function signatures(): HasMany
    {
        return $this->hasMany(
            InvestmentAgreementSignature::class,
            'investment_agreement_id'
        );
    }

    public function equityRound(): BelongsTo
    {
        return $this->belongsTo(
            EquityRound::class,
            'instrument_id'
        );
    }

    public function scopeForEquityRound($query, int $roundId)
    {
        return $query
            ->where('instrument_type', 'equity_round')
            ->where('instrument_id', $roundId);
    }

    public function hasSignatures(): bool
    {
        return $this->signatures()->exists();
    }

public static function activeFor(
    string $instrumentType,
    int $instrumentId
): ?self {
    return static::query()
        ->where('instrument_type', $instrumentType)
        ->where('instrument_id', $instrumentId)
        ->where('is_active', true)
        ->latest()
        ->first();
}
}
