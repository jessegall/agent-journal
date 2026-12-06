<?php

declare(strict_types=1);

namespace App\Bus\Routines\Exceptions;

use LogicException;

final class RoutineResumeInTransaction extends LogicException
{
    public static function forRun(string $id): self
    {
        return new self("Routine {$id} cannot resume while a writer transaction is open.");
    }
}
