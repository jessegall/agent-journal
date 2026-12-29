<?php

declare(strict_types=1);

namespace Domain\Artifacts\Still;

use RuntimeException;

/**
 * Thrown when no still file can be made of a screen.
 */
final class ScreenNotShown extends RuntimeException
{
    public function __construct(public readonly NotShownReason $reason)
    {
        parent::__construct($reason->value);
    }
}
