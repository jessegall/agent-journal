<?php

declare(strict_types=1);

namespace App\Bus\Routines\Exceptions;

use RuntimeException;

final class RoutineActionFailed extends RuntimeException
{
    private function __construct(public readonly string $failureCode)
    {
        parent::__construct("Routine action failed with code {$failureCode}.");
    }

    public static function withCode(string $code): self
    {
        return new self($code);
    }
}
