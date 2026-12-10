<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support\Exceptions;

use LogicException;

/**
 * A rename planned for a stretch of a file where no name of the file's tree stands, so it cannot be made.
 */
final class RenamePositionMissing extends LogicException
{
    /**
     * The refusal for the stretch from start to end.
     */
    public static function between(int $start, int $end): self
    {
        return new self("No tree node or comment stands at {$start} to {$end}, so the rename there cannot be made.");
    }
}
