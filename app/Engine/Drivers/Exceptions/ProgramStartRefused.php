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

        return new self('program_start.commands_running', __('core.engine.drivers.program_start_refused.commands_running', [
            'commands' => $named,
        ]));
    }

    /**
     * Refuses a start whose image is gone, was built on another machine or no longer has the bytes it ran on.
     */
    public static function imageUnavailable(): self
    {
        return new self('program_start.image_unavailable', __('core.engine.drivers.program_start_refused.image_unavailable'));
    }

    /**
     * Refuses a start for which more than one domain offers an image.
     */
    public static function ambiguousImage(): self
    {
        return new self('program_start.ambiguous_image', __('core.engine.drivers.program_start_refused.ambiguous_image'));
    }

    /**
     * Refuses to forget a session that changed since it was shown.
     */
    public static function sessionChanged(): self
    {
        return new self('program_start.session_changed', __('core.engine.drivers.program_start_refused.session_changed'));
    }

    /**
     * Refuses to forget a session while the agent works in it.
     */
    public static function sessionBusy(): self
    {
        return new self('program_start.session_busy', __('core.engine.drivers.program_start_refused.session_busy'));
    }
}
