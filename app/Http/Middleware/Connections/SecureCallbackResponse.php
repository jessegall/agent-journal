<?php

declare(strict_types=1);

namespace App\Http\Middleware\Connections;

use App\Http\Responses\PrivateResponseHeaders;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gives every answer of the integration callback listener the private headers: never stored, no referrer, no frames
 * and no third-party assets.
 */
final readonly class SecureCallbackResponse
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $response->headers->add(PrivateResponseHeaders::HEADERS);

        return $response;
    }

    /**
     * The one refusal the listener gives, whatever was wrong: not found, with the private headers and nothing of the
     * request in it.
     */
    public static function notFound(): Response
    {
        return new Response('', Response::HTTP_NOT_FOUND, PrivateResponseHeaders::HEADERS);
    }
}
