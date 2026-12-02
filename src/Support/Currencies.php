<?php

namespace Axcore\CoreSaas\Support;

/** Supported currencies, number formatting by interface language, and display price list. */
final class Currencies
{
    public const DEFAULT = 'USD';

    /** code => [name, web symbol, pdf symbol (font-safe), decimals] */
    public const ALL = [
        'USD' => ['US Dollar', '$', '$', 2],
        'EUR' => ['Euro', '€', '€', 2],
        'GBP' => ['Pound Sterling', '£', '£', 2],
        'PKR' => ['Pakistani Rupee', 'Rs', 'Rs', 0],
        'INR' => ['Indian Rupee', '₹', 'Rs', 0],
    ];

    /** Indicative list prices shown on the landing page: code => [monthly, yearly]. Subscriptions are billed in USD. */
    public const PRICES = [
        'USD' => [29, 299],
        'EUR' => [27, 279],
        'GBP' => [23, 239],
        'PKR' => [8000, 83000],
        'INR' => [2400, 24900],
    ];

    public static function codes(): array
    {
        return array_keys(self::ALL);
    }

    public static function valid(?string $code): bool
    {
        return $code !== null && isset(self::ALL[strtoupper($code)]);
    }

    public static function normalize(?string $code): string
    {
        $code = strtoupper((string) $code);

        return isset(self::ALL[$code]) ? $code : self::DEFAULT;
    }

    public static function symbol(?string $code = null, bool $pdf = false): string
    {
        $row = self::ALL[self::normalize($code)];

        return $pdf ? $row[2] : $row[1];
    }

    public static function label(string $code): string
    {
        return $code.' · '.self::ALL[$code][0].' ('.self::ALL[$code][1].')';
    }

    /** "$1,234.50" (en), "1.234,50 €" (it/de/pt). Negative amounts get a leading minus. */
    public static function format(float $amount, ?string $currency = null, ?string $locale = null, bool $pdf = false): string
    {
        $currency = self::normalize($currency);
        $locale = Locales::valid($locale) ? $locale : Locales::current();
        $decimals = self::ALL[$currency][3];
        $sym = self::symbol($currency, $pdf);
        $neg = $amount < 0 ? '-' : '';
        $abs = abs($amount);

        if (Locales::base($locale) === 'en') {
            return $neg.$sym.(strlen($sym) > 1 || $sym === '₹' ? ' ' : '').number_format($abs, $decimals);
        }

        return $neg.number_format($abs, $decimals, ',', '.')."\u{00A0}".$sym;
    }

    /** Plain number in the current language's style. */
    public static function number(float $n, int $decimals = 0, ?string $locale = null): string
    {
        $locale = Locales::valid($locale) ? $locale : Locales::current();

        return Locales::base($locale) === 'en' ? number_format($n, $decimals) : number_format($n, $decimals, ',', '.');
    }

    /** Landing-page price for a currency. */
    public static function price(string $currency, ?string $locale = null): array
    {
        $currency = self::normalize($currency);
        [$m, $y] = self::PRICES[$currency];

        return [
            'currency' => $currency,
            'monthly' => self::format($m, $currency, $locale),
            'yearly' => self::format($y, $currency, $locale),
            'monthly_amount' => $m,
            'yearly_amount' => $y,
            'yearly_per_month' => self::format(round($y / 12), $currency, $locale),
        ];
    }
}
