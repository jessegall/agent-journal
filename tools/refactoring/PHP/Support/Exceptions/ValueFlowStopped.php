<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support\Exceptions;

use RuntimeException;

/**
 * A value the flow tracer cannot follow further, with the place it stopped.
 */
final class ValueFlowStopped extends RuntimeException
{
    /**
     * @param  string  $reason
     * @return self
     */
    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
