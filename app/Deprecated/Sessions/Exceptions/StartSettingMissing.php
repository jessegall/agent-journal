<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Exceptions;

use RuntimeException;

/**
 * @deprecated
 */
final class StartSettingMissing extends RuntimeException
{
    public static function forName(string $name): self
    {
        return new self("A call to the journal needs {$name} in its environment; the journal's start sets it.");
    }
}
