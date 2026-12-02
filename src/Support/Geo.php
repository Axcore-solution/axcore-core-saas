<?php

namespace Axcore\CoreSaas\Support;

use Illuminate\Http\Request;
use MaxMind\Db\Reader;

/**
 * Visitor country from the IP address, using the bundled DB-IP "IP to Country Lite" database
 * (CC BY 4.0, https://db-ip.com). Nothing leaves the server. Falls back to the region of the
 * browser's Accept-Language header (e.g. en-PK).
 */
final class Geo
{
    private static ?Reader $reader = null;

    /** Countries that use the euro. */
    private const EURO = ['AT', 'BE', 'CY', 'EE', 'FI', 'FR', 'DE', 'GR', 'IE', 'IT', 'LV', 'LT', 'LU', 'MT', 'NL', 'PT', 'SK', 'SI', 'ES', 'HR', 'AD', 'MC', 'SM', 'VA', 'ME', 'XK'];

    public static function dbPath(): string
    {
        $custom = storage_path('app/geo/dbip-country-lite.mmdb');

        return is_file($custom) ? $custom : __DIR__.'/../../resources/geo/dbip-country-lite.mmdb';
    }

    public static function country(Request $request): ?string
    {
        $ip = $request->ip();
        if ($ip && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            try {
                self::$reader ??= new Reader(self::dbPath());
                $rec = self::$reader->get($ip);
                $code = $rec['country']['iso_code'] ?? null;
                if (is_string($code) && preg_match('/^[A-Z]{2}$/', $code)) {
                    return $code;
                }
            } catch (\Throwable) {
                // missing database or reader problem: fall through to the header
            }
        }

        if (preg_match('/[a-z]{2}[-_]([A-Za-z]{2})/', (string) $request->header('Accept-Language'), $m)) {
            return strtoupper($m[1]);
        }

        return null;
    }

    /** Currency a visitor from this country expects to see. */
    public static function currencyFor(?string $country): string
    {
        return match (true) {
            $country === 'PK' => 'PKR',
            $country === 'IN' => 'INR',
            $country === 'GB' => 'GBP',
            in_array($country, self::EURO, true) => 'EUR',
            default => 'USD',
        };
    }
}
