<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support\Exceptions;

use RuntimeException;

/**
 * A group of shared markup the extraction leaves for a user, with the reason.
 */
final class MarkupLeft extends RuntimeException
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
