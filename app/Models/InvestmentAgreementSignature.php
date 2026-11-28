<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvestmentAgreementSignature extends Model
{
    protected $fillable = [
        'investment_agreement_id',
        'user_id',
        'signed_name',
        'signature_path',
        'agreement_hash',
        'signed_at',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'signed_at' => 'datetime',
    ];

    public function agreement(): BelongsTo
    {
        return $this->belongsTo(
            InvestmentAgreement::class,
            'investment_agreement_id'
        );
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
