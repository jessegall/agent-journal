<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Exceptions;

use RuntimeException;

/**
 * A line socket could not be reached or broke off, such as a kept provider's stdio, whose generation is then over.
 *
 * @deprecated
 */
final class LineSocketLost extends RuntimeException
{
    public static function at(string $socket, string $reason): self
    {
        return new self("The line socket at {$socket} is lost: {$reason}.");
    }
}
