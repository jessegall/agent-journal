<?php

declare(strict_types=1);

namespace App\Bus\Routines\Exceptions;

use RuntimeException;
use Throwable;

final class RoutineActionFailed extends RuntimeException
{
    private function __construct(public readonly string $failureCode, Throwable|null $cause = null)
    {
        parent::__construct("Routine action failed with code {$failureCode}.", previous: $cause);
    }

    public static function withCode(string $code, Throwable|null $cause = null): self
    {
        return new self($code, $cause);
    }
}
