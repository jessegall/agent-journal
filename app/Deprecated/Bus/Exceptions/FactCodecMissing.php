<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Exceptions;

use LogicException;

/**
 * A recorded change a durable listener takes, or a delivery waiting, has no codec to write or read it.
 *
 * @deprecated
 */
final class FactCodecMissing extends LogicException
{
    public static function forEvent(string $event): self
    {
        return new self("The recorded change {$event} has no fact codec, so no durable listener can take it.");
    }

    public static function forKey(string $key): self
    {
        return new self("No fact codec reads the delivery key {$key}.");
    }

    public static function repeated(string $key): self
    {
        return new self("The fact codec key {$key} is registered twice.");
    }
}
