<?php

declare(strict_types=1);

namespace Domain\Plans\Exceptions;

use RuntimeException;

/**
 * The phase asked for by its id does not exist.
 *
 * @deprecated
 */
final class PhaseMissing extends RuntimeException
{
    public static function withId(string $phaseId): self
    {
        return new self("Phase {$phaseId} does not exist.");
    }
}
