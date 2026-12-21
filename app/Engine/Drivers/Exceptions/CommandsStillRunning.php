<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * An agent's container that is to be replaced, such as after an update, while commands it started there still run; it is
 * replaced once they ended.
 */
final class CommandsStillRunning extends DomainRefusal
{
    /**
     * Refuses to replace the container while the commands run.
     *
     * @param  list<string>  $commands
     * @return self
     */
    public static function named(array $commands): self
    {
        return new self('driver_start.commands_running', __('core.engine.drivers.commands_still_running', [
            'commands' => implode(', ', $commands),
        ]));
    }
}
