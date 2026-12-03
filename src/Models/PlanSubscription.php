<?php

namespace Axcore\CoreSaas\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlanSubscription extends Model
{
    protected $fillable = [
        'organization_id', 'plan', 'status', 'paypal_subscription_id',
        'provider', 'currency', 'cancel_at_period_end', 'started_at',
        'trial_ends_at', 'renews_at', 'cancelled_at',
    ];

    protected $casts = [
        'trial_ends_at' => 'datetime',
        'renews_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'started_at' => 'datetime',
        'cancel_at_period_end' => 'boolean',
    ];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /** Whether the organization may use the app: paid, in trial, in payment grace (past_due), or cancelled but paid up to renews_at. */
    public function isActive(): bool
    {
        return match ($this->status) {
            'active', 'past_due' => true,
            'trialing' => $this->trial_ends_at === null || $this->trial_ends_at->isFuture(),
            'cancelled' => (bool) $this->cancel_at_period_end && $this->renews_at !== null && $this->renews_at->isFuture(),
            default => false,
        };
    }
}
