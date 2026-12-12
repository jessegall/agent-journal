<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Exceptions;

use LogicException;

/**
 * Two providers or two drivers are stored under one key.
 */
final class ProgramKeyTaken extends LogicException
{
    /**
     * The failure for the key both classes are stored under.
     */
    public static function by(string $key, string $class, string $different): self
    {
        return new self("{$class} and {$different} are both stored under the key {$key}.");
    }
}
