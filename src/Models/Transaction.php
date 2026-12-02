<?php

namespace Axcore\CoreSaas\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Transaction extends Model
{
    protected $fillable = [
        'organization_id', 'ledger_account_id', 'direction', 'amount_cents', 'currency',
        'description', 'reference_type', 'reference_id', 'occurred_on',
    ];

    protected $casts = [
        'occurred_on' => 'date',
    ];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function ledgerAccount(): BelongsTo
    {
        return $this->belongsTo(LedgerAccount::class);
    }

    public function reference(): MorphTo
    {
        return $this->morphTo();
    }

    public function amount(): float
    {
        return $this->amount_cents / 100;
    }
}
