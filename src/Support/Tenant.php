<?php

namespace Axcore\CoreSaas\Support;

use Axcore\CoreSaas\Models\Organization;

/**
 * Holds the current request's tenant (Organization) for the duration of the request.
 * Set once by Http\Middleware\ResolveTenant; read by BelongsToOrganization and app code.
 */
class Tenant
{
    protected static ?Organization $current = null;

    public static function set(?Organization $organization): void
    {
        static::$current = $organization;
    }

    public static function current(): ?Organization
    {
        return static::$current;
    }

    public static function id(): ?int
    {
        return static::$current?->id;
    }
}
