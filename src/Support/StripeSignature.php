<?php

namespace Axcore\CoreSaas\Support;

/** Stripe-Signature (t=...,v1=...) verification: HMAC-SHA256 over "t.payload", timing-safe, 5 minute tolerance. */
final class StripeSignature
{
    public const TOLERANCE = 300;

    public static function verify(string $payload, ?string $header, string $secret, int $tolerance = self::TOLERANCE, ?int $now = null): bool
    {
        if ($header === null || $header === '' || $secret === '') {
            return false;
        }

        $timestamp = null;
        $signatures = [];

        foreach (explode(',', $header) as $part) {
            [$k, $v] = array_pad(explode('=', trim($part), 2), 2, '');
            if ($k === 't') {
                $timestamp = $v;
            } elseif ($k === 'v1' && $v !== '') {
                $signatures[] = $v;
            }
        }

        if ($timestamp === null || ! ctype_digit($timestamp) || ! $signatures) {
            return false;
        }

        if (abs(($now ?? time()) - (int) $timestamp) > $tolerance) {
            return false;
        }

        $expected = hash_hmac('sha256', $timestamp.'.'.$payload, $secret);

        foreach ($signatures as $signature) {
            if (hash_equals($expected, $signature)) {
                return true;
            }
        }

        return false;
    }

    /** True when the signature matches any of the given secrets (account endpoint and Connect endpoint secrets differ). */
    public static function verifyAny(string $payload, ?string $header, array $secrets, int $tolerance = self::TOLERANCE, ?int $now = null): bool
    {
        foreach (array_filter($secrets) as $secret) {
            if (self::verify($payload, $header, (string) $secret, $tolerance, $now)) {
                return true;
            }
        }

        return false;
    }
}
