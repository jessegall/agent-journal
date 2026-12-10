<?php

declare(strict_types=1);

namespace App\Deprecated\Assignments\Exceptions;

use App\Deprecated\Bus\Contracts\CommandRefusal;
use RuntimeException;

/**
 * @deprecated
 */
final class AssignmentGroupTooLarge extends RuntimeException implements CommandRefusal
{
    public static function for(int $count): self
    {
        return new self("This work unit exceeds the 1,000-record limit: it would cover {$count} records.");
    }
}
