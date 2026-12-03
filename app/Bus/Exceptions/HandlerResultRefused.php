<?php

declare(strict_types=1);

namespace App\Bus\Exceptions;

use LogicException;

/**
 * A handler, hook or state answered with a part its slot does not take; it names the method and the part's type.
 */
final class HandlerResultRefused extends LogicException
{
    private function __construct(public readonly string $method, public readonly string $partType, string $reason)
    {
        parent::__construct("{$method} refused {$partType}: {$reason}");
    }

    public static function at(string $method, mixed $part, string $reason): self
    {
        return new self($method, get_debug_type($part), $reason);
    }
}
