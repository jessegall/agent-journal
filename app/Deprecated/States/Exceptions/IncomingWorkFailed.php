<?php

declare(strict_types=1);

namespace App\Deprecated\States\Exceptions;

use App\Deprecated\Drivers\Hooks\Concerns\RendersHookFailure;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Incoming work failed before the stack was touched; the hook answers that the service is unavailable and nothing
 * of the hook is saved.
 *
 * @deprecated
 */
final class IncomingWorkFailed extends RuntimeException
{
    use RendersHookFailure;

    public static function forWork(string $class, Throwable $cause): self
    {
        return new self("The incoming work {$class} failed: {$cause->getMessage()}", 0, $cause);
    }

    protected function hookStatus(): int
    {
        return Response::HTTP_SERVICE_UNAVAILABLE;
    }
}
