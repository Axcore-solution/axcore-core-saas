<?php

namespace Axcore\CoreSaas\Http\Controllers;

use Axcore\CoreSaas\Mail\SupportNotifier;
use Axcore\CoreSaas\Services\LicenseBilling;
use Axcore\CoreSaas\Support\Locales;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Validator;

/**
 * The support desk pushes "our team replied / resolved your ticket" here (POST /webhooks/license-support);
 * the app e-mails the customer. A failure returns 500 so the server retries.
 */
class LicenseSupportWebhookController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $raw = $request->getContent();

        if (! LicenseBilling::verify($raw, $request->header('X-Axcore-Signature'), config('core-saas.license_server.secret'))) {
            return response()->json(['ok' => false, 'message' => 'invalid signature'], 401);
        }

        $body = json_decode($raw, true);
        $valid = is_array($body) && ($body['product'] ?? null) === config('core-saas.product') && Validator::make($body, [
            'event' => ['required', 'in:ticket.reply,ticket.status'],
            'ticket_id' => ['required', 'integer'],
            'ticket_number' => ['required', 'string', 'max:20'],
            'subject' => ['required', 'string', 'max:200'],
            'requester_email' => ['required', 'email'],
        ])->passes();

        if (! $valid) {
            return response()->json(['ok' => false, 'message' => 'invalid payload'], 422);
        }

        if (is_string($body['locale'] ?? null) && Locales::valid($body['locale'])) {
            app()->setLocale($body['locale']);
        }

        SupportNotifier::customer($body + ['requester_name' => '', 'message' => '']);

        return response()->json(['ok' => true]);
    }
}
