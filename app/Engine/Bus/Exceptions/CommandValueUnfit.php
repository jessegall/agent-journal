<?php

declare(strict_types=1);

namespace App\Engine\Bus\Exceptions;

/**
 * Thrown when a caller sent a value of another type than the command takes, such as a list for a text.
 */
final class CommandValueUnfit extends DomainRefusal
{
    /**
     * The refusal for the constructor value of the command that cannot be used.
     */
    public static function named(string $command, string $name): self
    {
        $shortName = class_basename($command);

        return new self('command.value_unfit', __('core.engine.bus.command_value_unfit.named', [
            'short_name' => $shortName,
            'name' => $name,
        ]));
    }
}
