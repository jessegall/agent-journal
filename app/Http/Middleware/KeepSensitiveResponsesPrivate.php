<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\Support\SensitiveRoute;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps the answer of a route marked sensitive out of every cache and every referrer, and what was sent to it out of the
 * session.
 */
final class KeepSensitiveResponsesPrivate
{
    /**
     * Answers the request, marking a sensitive route's answer as never stored and never referred to, and keeps no input to refill
     * its form with.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (SensitiveRoute::isSensitive($request)) {
            $response->setPrivate();

            $response->headers->addCacheControlDirective('no-store');

            $response->headers->set('Referrer-Policy', 'no-referrer');

            if ($request->hasSession()) {
                $request->session()->forget('_old_input');
            }
        }

        return $response;
    }
}
