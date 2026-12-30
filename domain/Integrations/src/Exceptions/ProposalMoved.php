<?php

declare(strict_types=1);

namespace Domain\Integrations\Exceptions;

use RuntimeException;

/**
 * Thrown when a proposal of a service changes while it is being approved.
 */
final class ProposalMoved extends RuntimeException
{
    /**
     * Another change reached the proposal first.
     */
    public static function whileApproving(): self
    {
        return new self('The proposal changed while it was approved.');
    }
}
