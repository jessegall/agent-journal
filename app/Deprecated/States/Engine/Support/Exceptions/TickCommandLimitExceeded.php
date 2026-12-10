<?php

declare(strict_types=1);

namespace App\Deprecated\States\Engine\Support\Exceptions;

use LogicException;

/**
 * @deprecated
 */
final class TickCommandLimitExceeded extends LogicException
{
    public static function count(int $count, int $most): self
    {
        return new self("A tick answers at most {$most} commands, not {$count}.");
    }
}
