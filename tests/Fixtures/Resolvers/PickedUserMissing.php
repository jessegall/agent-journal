<?php

declare(strict_types=1);

namespace Tests\Fixtures\Resolvers;

use RuntimeException;

/**
 * The user an entry picked is not there.
 */
final class PickedUserMissing extends RuntimeException
{
    public static function create(): self
    {
        return new self();
    }
}
