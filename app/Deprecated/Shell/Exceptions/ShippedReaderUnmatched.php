<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Exceptions;

use LogicException;

/**
 * A shipped reader names a core rule Core does not declare.
 *
 * @deprecated
 */
final class ShippedReaderUnmatched extends LogicException
{
    public static function forRule(string $rule): self
    {
        return new self("A shipped reader approves the core rule {$rule}, which Core does not declare.");
    }
}
