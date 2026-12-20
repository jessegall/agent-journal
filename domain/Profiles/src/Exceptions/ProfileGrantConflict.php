<?php

declare(strict_types=1);

namespace Domain\Profiles\Exceptions;

use LogicException;

/**
 * Two grants that profiles would keep under one key.
 */
final class ProfileGrantConflict extends LogicException
{
    /**
     * Refuses the second grant with the key.
     *
     * @param  string  $key
     * @param  class-string  $first
     * @param  class-string  $second
     * @return self
     */
    public static function twoGrants(string $key, string $first, string $second): self
    {
        return new self("{$first} and {$second} both name the grant {$key}. Give one of them another key.");
    }
}
