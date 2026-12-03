<?php

namespace Axcore\CoreSaas\Http\Controllers;

use Axcore\CoreSaas\Models\Organization;
use Axcore\CoreSaas\Services\LicenseBilling;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;

/**
 * Receives the billing hub's subscription-state push (POST /webhooks/license-billing). Verifies the
 * HMAC signature and ts window, then updates the organization's PlanSubscription. Idempotent.
 */
class LicenseBillingWebhookController extends Controller
{
    public function __invoke(Request $request, LicenseBilling $billing): JsonResponse
    {
        $raw = $request->getContent();

        if (! LicenseBilling::verify($raw, $request->header('X-Axcore-Signature'), config('core-saas.license_server.secret'))) {
            Log::warning('LicenseBilling webhook: bad signature or timestamp');

            return response()->json(['ok' => false, 'message' => 'invalid signature'], 401);
        }

        $body = json_decode($raw, true);

        if (! is_array($body) || ($body['product'] ?? null) !== config('core-saas.product')) {
            return response()->json(['ok' => false, 'message' => 'wrong product'], 422);
        }

        $ref = (string) ($body['org_ref'] ?? '');
        $org = ctype_digit($ref) ? Organization::find((int) $ref) : null;

        if (! $org) {
            return response()->json(['ok' => false, 'message' => 'unknown organization'], 404);
        }

        if (! in_array($body['status'] ?? null, LicenseBilling::STATUSES, true)) {
            return response()->json(['ok' => false, 'message' => 'unknown status'], 422);
        }

        $billing->apply($org, $body);

        return response()->json(['ok' => true]);
    }
}
