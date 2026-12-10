<?php

declare(strict_types=1);

namespace App\Engine\Records\Exceptions;

use InvalidArgumentException;

/**
 * A record type no listed domain offers.
 */
final class RecordTypeUnknown extends InvalidArgumentException
{
    /**
     * Refuses a record type no domain offers.
     */
    public static function for(string $type): self
    {
        return new self("No domain offers records of the type \"{$type}\".");
    }
}
