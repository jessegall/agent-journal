<?php

declare(strict_types=1);

namespace App\Bus\Routines\Exceptions;

use LogicException;

final class RoutineAdmissionClosed extends LogicException
{
    public static function disabled(): self
    {
        return new self('Routine admission is disabled.');
    }

    public static function outsideTransaction(): self
    {
        return new self('Routine admission requires an open writer transaction.');
    }
}
