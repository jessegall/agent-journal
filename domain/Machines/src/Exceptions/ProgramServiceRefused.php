<?php

declare(strict_types=1);

namespace Domain\Machines\Exceptions;

use RuntimeException;

/**
 * Thrown when the service of the machine program answers a step with another status than it has to.
 */
final class ProgramServiceRefused extends RuntimeException
{
    /**
     * The service answered with the status.
     *
     * @param  int  $status
     * @return self
     */
    public static function withStatus(int $status): self
    {
        return new self("The machine program service returned HTTP {$status}.");
    }
}
