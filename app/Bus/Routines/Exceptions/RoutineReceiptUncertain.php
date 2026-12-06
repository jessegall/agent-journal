<?php

declare(strict_types=1);

namespace App\Bus\Routines\Exceptions;

use App\Bus\Routines\ActionIdentity;
use RuntimeException;
use Throwable;

final class RoutineReceiptUncertain extends RuntimeException
{
    public static function forAction(ActionIdentity $identity, Throwable|null $cause = null): self
    {
        return new self("The writer receipt for {$identity->key()} could not be established.", previous: $cause);
    }
}
