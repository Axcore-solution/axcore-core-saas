<?php

namespace Axcore\CoreSaas\Models;

use Axcore\CoreSaas\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** A payment a business collects online from one of its own clients. The amount is always the DB value. */
class OnlinePayment extends Model
{
    use BelongsToOrganization;

    protected $fillable = [
        'organization_id', 'provider', 'payable_type', 'payable_id', 'provider_ref', 'capture_ref',
        'amount_cents', 'currency', 'status', 'refunded_cents', 'description', 'customer_email',
        'customer_name', 'return_token', 'failure_reason', 'paid_at', 'meta',
    ];

    protected $casts = [
        'amount_cents' => 'integer',
        'refunded_cents' => 'integer',
        'paid_at' => 'datetime',
        'meta' => 'array',
    ];

    protected $hidden = ['return_token'];

    public function payable(): MorphTo
    {
        return $this->morphTo();
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(OnlineRefund::class);
    }

    /** Major-unit amount, e.g. 12.5 (all supported currencies are handled as 2-decimal minor units). */
    public function amount(): float
    {
        return $this->amount_cents / 100;
    }

    public function refundable_cents(): int
    {
        return $this->isPaid() ? max(0, $this->amount_cents - $this->refunded_cents) : 0;
    }

    public function isPaid(): bool
    {
        return in_array($this->status, ['succeeded', 'partially_refunded', 'refunded'], true);
    }
}
