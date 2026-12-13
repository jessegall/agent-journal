<?php

declare(strict_types=1);

namespace App\Engine\Bus\Exceptions;

/**
 * Thrown when a caller left out a value a command cannot run without.
 */
final class CommandValueMissing extends DomainRefusal
{
    /**
     * The refusal for the constructor value of the command that was not sent.
     */
    public static function named(string $command, string $name): self
    {
        $shortName = class_basename($command);

        return new self('command.value_missing', __('core.engine.bus.command_value_missing.named', [
            'short_name' => $shortName,
            'name' => $name,
        ]));
    }
}
