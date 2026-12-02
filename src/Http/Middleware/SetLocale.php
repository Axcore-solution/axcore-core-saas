<?php

namespace Axcore\CoreSaas\Http\Middleware;

use Axcore\CoreSaas\Support\Currencies;
use Axcore\CoreSaas\Support\Geo;
use Axcore\CoreSaas\Support\Locales;
use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;

/**
 * Picks the interface language: ?lang= > cookie > signed-in user's gym/clinic setting > browser > en_US.
 * Also exposes the landing-page display currency (?cur= > cookie > visitor's country > default for the language) as
 * the request attribute "display_currency".
 */
class SetLocale
{
    public function handle(Request $request, Closure $next)
    {
        $locale = null;
        foreach ([$request->query('lang'), $request->cookie('lang')] as $candidate) {
            if (is_string($candidate) && Locales::valid($candidate)) {
                $locale = $candidate;
                break;
            }
        }
        $locale ??= $request->user()?->organization?->locale;
        if (! Locales::valid($locale)) {
            $locale = Locales::fromHeader($request->header('Accept-Language')) ?? Locales::DEFAULT;
        }

        app()->setLocale($locale);
        Carbon::setLocale(Locales::base($locale));

        $cur = $request->query('cur');
        if (! is_string($cur) || ! Currencies::valid($cur)) {
            $cur = $request->cookie('cur');
        }
        $country = Geo::country($request);
        $request->attributes->set('country', $country);
        $request->attributes->set('display_currency', is_string($cur) && Currencies::valid($cur) ? strtoupper($cur) : ($country ? Geo::currencyFor($country) : Locales::defaultCurrency($locale)));

        $response = $next($request);

        $q = $request->query('lang');
        if (is_string($q) && Locales::valid($q) && method_exists($response, 'withCookie')) {
            $response->withCookie(cookie('lang', $q, 60 * 24 * 365));
        }
        $c = $request->query('cur');
        if (is_string($c) && Currencies::valid($c) && method_exists($response, 'withCookie')) {
            $response->withCookie(cookie('cur', strtoupper($c), 60 * 24 * 365));
        }

        return $response;
    }
}
