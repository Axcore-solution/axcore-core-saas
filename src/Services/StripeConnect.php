<?php

namespace Axcore\CoreSaas\Services;

use Axcore\CoreSaas\Exceptions\PaymentException;
use Axcore\CoreSaas\Models\Organization;
use Axcore\CoreSaas\Models\PaymentGateway;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/** Stripe Connect onboarding: each organization gets its own connected account (Standard or Express). */
class StripeConnect
{
    /** Creates the connected account if missing, then returns Stripe's hosted onboarding URL. */
    public function createAccountLink(Organization $org, string $returnUrl, string $refreshUrl): string
    {
        $record = PaymentGateway::withoutGlobalScopes()->firstOrCreate(
            ['organization_id' => $org->id, 'provider' => 'stripe'],
            ['status' => 'pending'],
        );

        if (! $record->account_ref) {
            $type = config('core-saas.stripe.connect_type') === 'express' ? 'express' : 'standard';

            $body = ['type' => $type, 'metadata' => ['organization_id' => (string) $org->id]];
            if ($org->billing_email) {
                $body['email'] = $org->billing_email;
            }
            if ($type === 'express') {
                $body['capabilities'] = ['card_payments' => ['requested' => true], 'transfers' => ['requested' => true]];
            }

            $response = $this->http('acct-org-'.$org->id)->post('https://api.stripe.com/v1/accounts', $body);
            $this->ensure($response);

            $record->forceFill([
                'account_ref' => $response->json('id'),
                'status' => $record->status === 'disabled' ? 'pending' : $record->status,
                'meta' => array_merge($record->meta ?? [], ['connect_type' => $type]),
            ])->save();
        } elseif ($record->status === 'disabled') {
            $record->forceFill(['status' => 'pending'])->save();
        }

        $link = $this->http()->post('https://api.stripe.com/v1/account_links', [
            'account' => $record->account_ref,
            'refresh_url' => $refreshUrl,
            'return_url' => $returnUrl,
            'type' => 'account_onboarding',
        ]);
        $this->ensure($link);

        return (string) $link->json('url');
    }

    /** Retrieves the account and marks the gateway active when charges are enabled. */
    public function syncStatus(Organization $org): ?PaymentGateway
    {
        $record = PaymentGateway::withoutGlobalScopes()
            ->where('organization_id', $org->id)->where('provider', 'stripe')->first();

        if (! $record || ! $record->account_ref) {
            return $record;
        }

        $response = $this->http()->get('https://api.stripe.com/v1/accounts/'.$record->account_ref);
        $this->ensure($response);

        $record->forceFill([
            'status' => $response->json('charges_enabled') ? 'active' : 'pending',
            'meta' => array_merge($record->meta ?? [], [
                'charges_enabled' => (bool) $response->json('charges_enabled'),
                'payouts_enabled' => (bool) $response->json('payouts_enabled'),
                'details_submitted' => (bool) $response->json('details_submitted'),
            ]),
        ])->save();

        return $record;
    }

    protected function http(?string $idempotencyKey = null): PendingRequest
    {
        $secret = (string) config('core-saas.stripe.secret');

        if ($secret === '') {
            throw PaymentException::t('not_configured');
        }

        $request = Http::withBasicAuth($secret, '')->asForm()->acceptJson()->timeout(20);

        return $idempotencyKey ? $request->withHeaders(['Idempotency-Key' => $idempotencyKey]) : $request;
    }

    protected function ensure(Response $response): void
    {
        if ($response->successful()) {
            return;
        }

        Log::warning('Stripe Connect API error', [
            'status' => $response->status(),
            'code' => $response->json('error.code'),
            'message' => $response->json('error.message'),
        ]);

        throw PaymentException::t('connect_failed');
    }
}
