<?php

namespace Axcore\CoreSaas\Support;

use Axcore\CoreSaas\Http\Controllers\SupportController;
use Illuminate\Support\Facades\Route;

/**
 * Call inside the app's signed-in, tenant-resolved route group, but OUTSIDE the subscription check:
 * a customer whose trial or plan ended must still be able to ask for help.
 */
class SupportRoutes
{
    public static function register(): void
    {
        Route::get('/help', [SupportController::class, 'index'])->name('support.index');
        Route::post('/help/tickets', [SupportController::class, 'store'])->name('support.store')->middleware('throttle:6,1,support-new');
        Route::whereNumber('ticket')->group(function () {
            Route::get('/help/tickets/{ticket}', [SupportController::class, 'show'])->name('support.show');
            Route::post('/help/tickets/{ticket}/reply', [SupportController::class, 'reply'])->name('support.reply')->middleware('throttle:15,1,support-reply');
            Route::post('/help/tickets/{ticket}/close', [SupportController::class, 'close'])->name('support.close')->middleware('throttle:15,1,support-close');
        });
    }
}
