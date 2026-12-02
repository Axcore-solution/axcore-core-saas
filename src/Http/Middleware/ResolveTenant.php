<?php

namespace Axcore\CoreSaas\Http\Middleware;

use Axcore\CoreSaas\Support\Tenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Derives the current tenant from the authenticated user and makes it available via
 * Axcore\CoreSaas\Support\Tenant for the rest of the request (global scopes, policies, views).
 * The authenticated user model must expose organization_id or an organization() relation.
 */
class ResolveTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && method_exists($user, 'organization')) {
            Tenant::set($user->organization);
        }

        return $next($request);
    }
}
