<?php

use Axcore\CoreSaas\Support\Currencies;
use Axcore\CoreSaas\Support\Locales;
use Illuminate\Support\Facades\Route;

// /lang/it and /currency/EUR remember the choice in a cookie and go back to where the visitor was.
Route::middleware('web')->group(function () {
    Route::get('/lang/{code}', function (string $code) {
        abort_unless(Locales::valid($code), 404);

        return back(fallback: '/')->withCookie(cookie('lang', $code, 60 * 24 * 365));
    })->name('locale.set');

    Route::get('/currency/{code}', function (string $code) {
        abort_unless(Currencies::valid($code), 404);

        return back(fallback: '/')->withCookie(cookie('cur', strtoupper($code), 60 * 24 * 365));
    })->name('currency.set');
});
