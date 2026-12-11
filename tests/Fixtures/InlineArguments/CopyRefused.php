<?php

declare(strict_types=1);

namespace Tests\Fixtures\InlineArguments;

use RuntimeException;

/**
 * An exception's factory builds its own message, so its new self() passes the inline argument check.
 */
final class CopyRefused extends RuntimeException
{
    public static function between(string $source, string $target): self
    {
        return new self(sprintf(
            'Copy %s to %s was refused.',
            $source,
            $target,
        ));
    }
}
