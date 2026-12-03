<?php

namespace Axcore\CoreSaas\Models;

use Axcore\CoreSaas\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;

/**
 * One organization's connection to one payment provider. Stripe: a Connect account id.
 * PayPal: the organization's own REST app credentials (encrypted at rest, never serialised).
 */
class PaymentGateway extends Model
{
    use BelongsToOrganization;

    public const STRIPE = 'stripe';
    public const PAYPAL = 'paypal';
    public const PROVIDERS = [self::STRIPE, self::PAYPAL];

    protected $fillable = ['organization_id', 'provider', 'status', 'account_ref', 'credentials', 'meta'];

    protected $hidden = ['credentials'];

    protected $casts = [
        'credentials' => 'encrypted:array',
        'meta' => 'array',
    ];

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function credential(string $key, mixed $default = null): mixed
    {
        return ($this->credentials ?? [])[$key] ?? $default;
    }
}
