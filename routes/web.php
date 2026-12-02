<?php

use App\Http\Controllers\LinkController;
use App\Http\Controllers\RedirectController;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

Route::get('/', [LinkController::class, 'index'])->name('links.index');
Route::post('/links', [LinkController::class, 'store'])->name('links.store');
Route::get('/links/{link}/edit', [LinkController::class, 'edit'])->name('links.edit');
Route::put('/links/{link}', [LinkController::class, 'update'])->name('links.update');
Route::delete('/links/{link}', [LinkController::class, 'destroy'])->name('links.destroy');
Route::get('/links/{link}/stats', [LinkController::class, 'stats'])->name('links.stats');

// The hot path: no session, cookies, CSRF or Inertia, just a lookup, an insert and a redirect.
Route::get('/{slug}', RedirectController::class)
    ->where('slug', '[a-z0-9-]{3,32}')
    ->withoutMiddleware([
        EncryptCookies::class,
        AddQueuedCookiesToResponse::class,
        StartSession::class,
        ShareErrorsFromSession::class,
        PreventRequestForgery::class,
        HandleInertiaRequests::class,
        AddLinkHeadersForPreloadedAssets::class,
    ])
    ->name('links.redirect');
