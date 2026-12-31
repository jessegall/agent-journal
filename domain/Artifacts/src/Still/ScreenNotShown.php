<?php

declare(strict_types=1);

namespace Domain\Artifacts\Still;

use RuntimeException;

/**
 * Thrown when no still file can be made of a screen.
 */
final class ScreenNotShown extends RuntimeException
{
    /**
     * @param  NotShownReason  $reason
     * @param  list<string>  $circle  the ids that lead back to each other
     */
    public function __construct(public readonly NotShownReason $reason, public readonly array $circle = [])
    {
        parent::__construct($reason->value);
    }
}
