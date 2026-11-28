<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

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

    protected $casts = [
        'is_active' => 'boolean',
        'version' => 'integer',
    ];

    public function signatures(): HasMany
    {
        return $this->hasMany(
            InvestmentAgreementSignature::class
        );
    }

    public function scopeActiveFor(
        $query,
        string $type,
        int $instrumentId
    ) {
        return $query
            ->where('instrument_type', $type)
            ->where('instrument_id', $instrumentId)
            ->where('is_active', true);
    }
}
