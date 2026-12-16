<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * A program start that would cut something off, with the refusal code a caller answers by.
 */
final class ProgramStartRefused extends DomainRefusal
{
    /**
     * Refuses to replace an agent's container while commands it started there still run.
     *
     * @param  list<string>  $commands
     * @return self
     */
    public static function commandsRunning(array $commands): self
    {
        $named = implode(', ', $commands);

        return new self('program_start.commands_running', __('core.engine.drivers.program_start_refused.commands_running', ['commands' => $named]));
    }

    /**
     * Refuses a start whose image is gone, was built on another machine or no longer has the bytes it ran on.
     */
    public static function imageUnavailable(): self
    {
        return new self('program_start.image_unavailable', __('core.engine.drivers.program_start_refused.image_unavailable'));
    }
}
