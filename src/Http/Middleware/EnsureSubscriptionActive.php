<?php

namespace Axcore\CoreSaas\Http\Middleware;

use Axcore\CoreSaas\Support\Tenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blocks access to the app once the organization's subscription has lapsed, always allowing
 * through the billing/renew routes themselves (named in the `core-saas.billing_routes` config
 * or simply excluded by name below) so a locked-out owner can still pay.
 */
class EnsureSubscriptionActive
{
    protected array $alwaysAllowed = ['billing.*', 'logout'];

    public function handle(Request $request, Closure $next): Response
    {
        foreach ($this->alwaysAllowed as $pattern) {
            if ($request->routeIs($pattern)) {
                return $next($request);
            }
        }

        $org = Tenant::current();
        $subscription = $org?->activeSubscription;

        if ($subscription && $subscription->isActive()) {
            return $next($request);
        }

        return redirect()->route('billing.index')
            ->with('subscription_expired', true);
    }
}
