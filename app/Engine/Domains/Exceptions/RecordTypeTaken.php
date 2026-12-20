<?php

declare(strict_types=1);

namespace App\Engine\Domains\Exceptions;

use LogicException;

/**
 * Refuses two record types of one name, as a link names the type of its record.
 */
final class RecordTypeTaken extends LogicException
{
    /**
     * Refuses a record type two owners name.
     */
    public static function by(string $type, string $first, string $second): self
    {
        return new self("The record type {$type} is named by both {$first} and {$second}.");
    }
}
