<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Middleware\Mcp;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Refuses an MCP message over 256 KiB or nested deeper than 32 levels before the package parses it. It never logs the
 * body.
 *
 * @deprecated
 */
final readonly class LimitMcpMessage
{
    public const int BYTE_LIMIT = 262144;

    public const int MAX_DEPTH = 32;

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $body = $request->getContent();

        if ($this->exceedsMessageSize($body)) {
            return new JsonResponse(
                ['message' => 'The message is larger than '.self::BYTE_LIMIT.' bytes.'],
                Response::HTTP_REQUEST_ENTITY_TOO_LARGE,
            );
        }

        if ($this->exceedsJsonDepth($body)) {
            return new JsonResponse(
                ['message' => 'The message is nested deeper than '.self::MAX_DEPTH.' levels.'],
                Response::HTTP_BAD_REQUEST,
            );
        }

        return $next($request);
    }

    private function exceedsMessageSize(string $body): bool
    {
        return strlen($body) > self::BYTE_LIMIT;
    }

    private function exceedsJsonDepth(string $body): bool
    {
        return ! json_validate($body, self::MAX_DEPTH) && json_last_error() === JSON_ERROR_DEPTH;
    }
}
