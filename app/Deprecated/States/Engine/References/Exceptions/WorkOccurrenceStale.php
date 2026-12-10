<?php

declare(strict_types=1);

namespace App\Deprecated\States\Engine\References\Exceptions;

use App\Deprecated\Support\References\WorkOccurrence;
use RuntimeException;

/**
 * @deprecated
 */
final class WorkOccurrenceStale extends RuntimeException
{
    public static function for(WorkOccurrence $occurrence): self
    {
        return new self("The work of {$occurrence->description()} is over, so a tick of it may change nothing.");
    }

    public static function withoutSubject(string $typeKey): self
    {
        return new self("The work of {$typeKey} is about no subject, so it has no subject to lock.");
    }
}
