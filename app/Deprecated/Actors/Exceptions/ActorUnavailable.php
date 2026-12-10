<?php

declare(strict_types=1);

namespace App\Deprecated\Actors\Exceptions;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Bus\Contracts\CommandRefusal;
use App\Deprecated\Support\Exceptions\Concerns\ThrowsLater;
use RuntimeException;

/**
 * An actor that cannot be reached: missing, retired or not allowed, which all read the same.
 *
 * @deprecated
 */
final class ActorUnavailable extends RuntimeException implements CommandRefusal
{
    /**
     * @use ThrowsLater<ActorUnavailable>
     */
    use ThrowsLater;

    public static function forIdentity(ActorReference $identity): self
    {
        return new self("{$identity->type} {$identity->id} is not available.");
    }
}
