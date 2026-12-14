<?php

declare(strict_types=1);

namespace App\Engine\Bus\Exceptions;

/**
 * A command was run by an actor of another type than the one it is for.
 */
final class ActorTypeRefused extends DomainRefusal
{
    /**
     * Refuses the command for an actor who is not of the type it is for.
     */
    public static function for(string $command, string $type): self
    {
        $shortName = class_basename($command);

        return new self('command.actor_type', __('core.engine.bus.actor_type_refused', [
            'command' => $shortName,
            'type' => $type,
        ]));
    }
}
