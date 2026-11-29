<?php

declare(strict_types=1);

namespace App\Assignments\Exceptions;

use App\Bus\Contracts\CommandRefusal;
use RuntimeException;

/**
 * candidates that would list more records than one candidates may; it gives out none rather than a first part.
 */
final class AssignmentCandidatesTooLarge extends RuntimeException implements CommandRefusal
{
    public static function holding(string $record, int $largest): self
    {
        return new self("{$record} holds more than {$largest} records, more than one pool may list.");
    }
}
