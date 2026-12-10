<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Exceptions;

use LogicException;

/**
 * A handler, hook or state answered with a part its slot does not take; it names the method and the part's type.
 *
 * @deprecated
 */
final class HandlerResultRefused extends LogicException
{
    private function __construct(public readonly string $method, public readonly string $pieceType, string $reason)
    {
        parent::__construct("{$method} refused {$pieceType}: {$reason}");
    }

    public static function at(string $method, mixed $piece, string $reason): self
    {
        return new self($method, get_debug_type($piece), $reason);
    }
}
