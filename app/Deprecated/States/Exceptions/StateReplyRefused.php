<?php

declare(strict_types=1);

namespace App\Deprecated\States\Exceptions;

use LogicException;

/**
 * A state answered a hook or a fact with something its caller does not run.
 *
 * @deprecated
 */
final class StateReplyRefused extends LogicException
{
    public static function tooMany(string $listener, int $count, int $most): self
    {
        return new self("{$listener} returned {$count} commands and events. A listener can return at most {$most}.");
    }

    public static function notAnEffect(string $listener, mixed $reply): self
    {
        $type = get_debug_type($reply);

        return new self("{$listener} returned {$type}. A listener returns nothing, a command, an event, or several.");
    }
}
