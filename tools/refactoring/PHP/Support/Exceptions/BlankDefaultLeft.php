<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support\Exceptions;

use RuntimeException;

/**
 * A text that defaults to a blank string which the blank-strings tool cannot make an Option safely, with the reason a
 * person fixes it by hand.
 */
final class BlankDefaultLeft extends RuntimeException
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
