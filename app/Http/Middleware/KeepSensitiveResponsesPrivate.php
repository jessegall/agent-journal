<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps the answer of a route marked sensitive out of every cache and every referrer, such as a sign-in handoff.
 */
final class KeepSensitiveResponsesPrivate
{
    /**
     * Answers the request, marking a sensitive route's answer as never stored and never referred to.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (SensitiveRoute::isSensitive($request)) {
            $response->setPrivate();

            $response->headers->addCacheControlDirective('no-store');

            $response->headers->set('Referrer-Policy', 'no-referrer');
        }

        return $response;
    }
}
