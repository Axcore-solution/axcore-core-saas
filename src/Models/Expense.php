<?php

namespace Axcore\CoreSaas\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Expense extends Model
{
    protected $fillable = [
        'organization_id', 'category', 'description', 'amount_cents', 'currency', 'spent_on',
    ];

    protected $casts = [
        'spent_on' => 'date',
    ];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function amount(): float
    {
        return $this->amount_cents / 100;
    }
}
