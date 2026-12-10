<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Middleware\Web;

use App\Deprecated\Bus\RequestKey;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Reads a user's Idempotency-Key header into the request's key, so the write the request carries is receipted under
 * it; a command that requires a key is refused by the bus when the header is missing.
 *
 * @deprecated
 */
final readonly class ReadIdempotencyKey
{
    private const string HEADER = 'Idempotency-Key';

    public function __construct(private RequestKey $key) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $idempotencyKey = (string) $request->headers->get(self::HEADER, (string) Str::ulid());

        return $this->key->within(
            $idempotencyKey,
            fn (): Response => $next($request),
        );
    }
}
