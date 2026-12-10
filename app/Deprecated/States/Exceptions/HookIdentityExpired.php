<?php

declare(strict_types=1);

namespace App\Deprecated\States\Exceptions;

use App\Deprecated\Drivers\Hooks\Concerns\RendersHookFailure;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

/**
 * A hook call issued outside the retry window, so it can be neither a new call nor a retry of an old one.
 *
 * @deprecated
 */
final class HookIdentityExpired extends RuntimeException
{
    use RendersHookFailure;

    public static function forCall(string $callId, int $windowSeconds): self
    {
        return new self(
            "The hook call {$callId} was issued more than {$windowSeconds} seconds from now and is refused.",
        );
    }

    protected function hookStatus(): int
    {
        return Response::HTTP_CONFLICT;
    }
}
