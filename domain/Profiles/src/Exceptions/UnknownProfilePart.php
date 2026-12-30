<?php

declare(strict_types=1);

namespace Domain\Profiles\Exceptions;

use LogicException;

/**
 * Thrown when a part is named that a profile does not have.
 */
final class UnknownProfilePart extends LogicException
{
    /**
     * No profile has a part of the name.
     *
     * @param  string  $part
     * @return self
     */
    public static function named(string $part): self
    {
        return new self("A profile has no part {$part}.");
    }
}
