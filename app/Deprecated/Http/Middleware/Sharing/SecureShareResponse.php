<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Middleware\Sharing;

use App\Deprecated\Http\Responses\PrivateResponseHeaderSet;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gives every answer of the share listener the same safe headers: never stored, no referrer, no frames, no indexing,
 * a strict content policy, and no cookie.
 *
 * @deprecated
 */
final readonly class SecureShareResponse
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        foreach ($response->headers->getCookies() as $cookie) {
            $response->headers->removeCookie($cookie->getName(), $cookie->getPath(), $cookie->getDomain());
        }

        $response->headers->add(PrivateResponseHeaderSet::HEADERS);

        return $response;
    }
}
