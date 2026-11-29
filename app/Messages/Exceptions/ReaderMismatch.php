<?php

declare(strict_types=1);

namespace App\Messages\Exceptions;

use LogicException;

/**
 * Work for a read was asked by an actor that is not the read's reader.
 */
final class ReaderMismatch extends LogicException
{
    public static function forRead(string $messageId): self
    {
        return new self("The work for the read of message {$messageId} may only be asked by its reader.");
    }
}
