<?php

namespace Axcore\CoreSaas\Concerns;

use Axcore\CoreSaas\Models\Organization;
use Axcore\CoreSaas\Support\Tenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Scopes a model to the current tenant (Organization) automatically on every query,
 * and stamps organization_id on create. Add to every tenant-owned model in a product app.
 */
trait BelongsToOrganization
{
    public static function bootBelongsToOrganization(): void
    {
        static::addGlobalScope('organization', function (Builder $builder) {
            if ($orgId = Tenant::id()) {
                $builder->where($builder->getModel()->getTable().'.organization_id', $orgId);
            }
        });

        static::creating(function ($model) {
            if (empty($model->organization_id) && $orgId = Tenant::id()) {
                $model->organization_id = $orgId;
            }
        });
    }

    /**
     * Route model binding can run before the tenant middleware, when the global scope is not
     * active yet. Always pin the lookup to the signed-in user's organization so one gym can
     * never load another gym's record by changing an id in the URL. Fails closed.
     */
    public function resolveRouteBinding($value, $field = null)
    {
        $orgId = Tenant::id() ?? auth()->user()?->organization_id;

        if (! $orgId) {
            return null;
        }

        return $this->newQuery()
            ->where($this->getTable().'.'.($field ?? $this->getRouteKeyName()), $value)
            ->where($this->getTable().'.organization_id', $orgId)
            ->first();
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }
}
