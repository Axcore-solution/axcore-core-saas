<?php

namespace Axcore\CoreSaas\Services;

use Axcore\CoreSaas\Exceptions\SupportException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Client of the support desk on license.axcore.org. Tickets live there; the app only opens, lists,
 * reads, replies to and closes them. Requests are signed exactly like LicenseBilling's.
 */
class SupportDesk
{
    public const CATEGORIES = ['question', 'problem', 'billing', 'idea'];
    public const PRIORITIES = ['normal', 'high'];

    /** @return array<int,array<string,mixed>> */
    public function tickets(array $who): array
    {
        return $this->call('list', $who)['tickets'] ?? [];
    }

    /** @return array{ticket:array<string,mixed>,messages:array<int,array<string,mixed>>} */
    public function show(array $who, int $id): array
    {
        return $this->call('show', $who + ['ticket_id' => $id]);
    }

    /** @return array<string,mixed> the new ticket */
    public function create(array $who, array $ticket): array
    {
        return $this->call('create', $who + $ticket)['ticket'];
    }

    /** @return array<string,mixed> the ticket */
    public function reply(array $who, int $id, string $message): array
    {
        return $this->call('reply', $who + ['ticket_id' => $id, 'message' => $message])['ticket'];
    }

    public function close(array $who, int $id): void
    {
        $this->call('close', $who + ['ticket_id' => $id]);
    }

    /** @return array<string,mixed> */
    private function call(string $action, array $payload): array
    {
        $secret = config('core-saas.license_server.secret');

        if (! $secret) {
            Log::warning('SupportDesk: no license_server secret configured.');
            throw new SupportException(__('core-saas::support.unavailable'), 503);
        }

        $body = json_encode(['ts' => time()] + $payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        try {
            $response = Http::withBody($body, 'application/json')
                ->withHeaders(['X-Axcore-Signature' => LicenseBilling::sign($body, $secret), 'Accept' => 'application/json'])
                ->timeout(15)
                ->post(rtrim((string) config('core-saas.license_server.url'), '/').'/api/support/'.$action);
        } catch (ConnectionException $e) {
            Log::warning("SupportDesk: {$action} could not reach the server: ".$e->getMessage());
            throw new SupportException(__('core-saas::support.unavailable'), 503);
        }

        $data = $response->json();

        if (! is_array($data) || empty($data['ok'])) {
            Log::warning("SupportDesk: {$action} refused", ['status' => $response->status()]);
            $key = match ($response->status()) {
                404 => 'not_found', 409 => 'is_closed', 429 => 'too_many', default => 'unavailable',
            };
            throw new SupportException(__('core-saas::support.'.$key), $response->status() ?: 503);
        }

        return $data;
    }
}
