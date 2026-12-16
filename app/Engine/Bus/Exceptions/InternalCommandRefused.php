<?php

declare(strict_types=1);

namespace App\Engine\Bus\Exceptions;

/**
 * Thrown when a page or a tool asks to build a command only the journal itself may build.
 */
final class InternalCommandRefused extends DomainRefusal
{
    /**
     * The refusal for building the internal command from what a page or tool sent.
     */
    public static function forCommand(string $command): self
    {
        $shortName = class_basename($command);

        return new self('command.internal', __('core.engine.bus.internal_command_refused.for_command', [
            'short_name' => $shortName,
        ]));
    }
}
