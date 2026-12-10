<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Exceptions;

use App\Deprecated\Bus\Contracts\CommandRefusal;
use RuntimeException;

/**
 * @deprecated
 */
final class AgentActorRequired extends RuntimeException implements CommandRefusal
{
    public static function forActor(string $type): self
    {
        return new self("Only an agent may do this; the actor of this request is a {$type}.");
    }
}
