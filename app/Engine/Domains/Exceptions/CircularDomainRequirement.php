<?php

declare(strict_types=1);

namespace App\Engine\Domains\Exceptions;

use LogicException;

/**
 * Enabled domains require each other in a circle, so none of them can stand without another.
 */
final class CircularDomainRequirement extends LogicException
{
    /**
     * Fails for domains that require each other in the given order, the first repeated at the end.
     *
     * @param  list<string>  $cycle
     * @return self
     */
    public static function of(array $cycle): self
    {
        $names = implode(', ', $cycle);

        return new self("Domains may never require each other in a circle, as these do: {$names}.");
    }
}
