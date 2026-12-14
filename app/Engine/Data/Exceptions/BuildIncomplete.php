<?php

declare(strict_types=1);

namespace App\Engine\Data\Exceptions;

use LogicException;

/**
 * A value class built through its builder before every required value was set.
 */
final class BuildIncomplete extends LogicException
{
    /**
     * Refuses to build the class while the named values are missing.
     *
     * @param  string  $class
     * @param  list<string>  $missing
     * @return self
     */
    public static function missing(string $class, array $missing): self
    {
        $names = implode(', ', $missing);

        return new self("{$class} cannot be built without {$names}.");
    }
}
