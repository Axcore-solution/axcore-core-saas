<?php

namespace Axcore\CoreSaas\Models;

use Axcore\CoreSaas\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OnlineRefund extends Model
{
    use BelongsToOrganization;

    protected $fillable = ['online_payment_id', 'organization_id', 'amount_cents', 'provider_ref', 'status', 'reason'];

    protected $casts = ['amount_cents' => 'integer'];

    public function payment(): BelongsTo
    {
        return $this->belongsTo(OnlinePayment::class, 'online_payment_id');
    }

    public function amount(): float
    {
        return $this->amount_cents / 100;
    }
}
