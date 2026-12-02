<?php

namespace Axcore\CoreSaas\Support;

/** Supported interface languages and the currency that goes with each by default. */
final class Locales
{
    public const DEFAULT = 'en_US';

    /** code => [native name, short label, html lang, default currency] */
    public const ALL = [
        'en_US' => ['English (US)', 'EN-US', 'en-US', 'USD'],
        'en_GB' => ['English (UK)', 'EN-UK', 'en-GB', 'GBP'],
        'it' => ['Italiano', 'IT', 'it', 'EUR'],
        'de' => ['Deutsch', 'DE', 'de', 'EUR'],
        'pt' => ['Português', 'PT', 'pt', 'EUR'],
    ];

    public static function codes(): array
    {
        return array_keys(self::ALL);
    }

    public static function valid(?string $code): bool
    {
        return $code !== null && isset(self::ALL[$code]);
    }

    public static function current(): string
    {
        $l = app()->getLocale();

        return self::valid($l) ? $l : self::DEFAULT;
    }

    public static function name(?string $code = null): string
    {
        return self::ALL[$code ?? self::current()][0];
    }

    public static function htmlLang(?string $code = null): string
    {
        return self::ALL[$code ?? self::current()][2];
    }

    /** Language only ("en", "it"...) for Carbon and number formatting. */
    public static function base(?string $code = null): string
    {
        return substr($code ?? self::current(), 0, 2);
    }

    public static function defaultCurrency(?string $code = null): string
    {
        return self::ALL[$code ?? self::current()][3];
    }

    /** Best match from an Accept-Language header, or null. */
    public static function fromHeader(?string $header): ?string
    {
        foreach (preg_split('/\s*,\s*/', strtolower((string) $header)) as $part) {
            $tag = str_replace('-', '_', trim(explode(';', $part)[0]));
            if (in_array($tag, ['en_gb', 'en_au', 'en_ie'], true)) {
                return 'en_GB';
            }
            if (str_starts_with($tag, 'en')) {
                return 'en_US';
            }
            foreach (['it', 'de', 'pt'] as $l) {
                if (str_starts_with($tag, $l)) {
                    return $l;
                }
            }
        }

        return null;
    }
}
