<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * What a route a program calls with its bearer token leaves out: a browser's cookies and session, which it never sends
 * back, so each call would start and save a session of its own.
 */
final class MachineRoute
{
    /**
     * The middleware of a browser's cookies and session.
     *
     * @var list<class-string>
     */
    public const array BROWSER_MIDDLEWARE = [
        EncryptCookies::class,
        AddQueuedCookiesToResponse::class,
        StartSession::class,
        ShareErrorsFromSession::class,
    ];
}
