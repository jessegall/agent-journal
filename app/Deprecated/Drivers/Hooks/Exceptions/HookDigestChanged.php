<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Hooks\Exceptions;

use App\Deprecated\Drivers\Hooks\Concerns\RendersHookFailure;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

/**
 * A retry of a recorded hook call whose input differs from the first one, so it is not the same call.
 *
 * @deprecated
 */
final class HookDigestChanged extends RuntimeException
{
    use RendersHookFailure;

    public static function forCall(string $hookId): self
    {
        return new self("The hook call {$hookId} was recorded with other input; a retry must send the same input.");
    }

    protected function hookStatus(): int
    {
        return Response::HTTP_CONFLICT;
    }
}
