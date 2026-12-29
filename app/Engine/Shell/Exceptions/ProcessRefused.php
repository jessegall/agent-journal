<?php

declare(strict_types=1);

namespace App\Engine\Shell\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * A change to a process refused, with the refusal code a caller answers by.
 */
final class ProcessRefused extends DomainRefusal
{
    /**
     * Refuses a process that has ended already.
     *
     * @param  string  $name  the name the process has on the screens
     * @return self
     */
    public static function finished(string $name): self
    {
        return new self(
            'process.finished',
            __('core.engine.shell.process_refused.finished', ['name' => $name]),
        );
    }

    /**
     * Refuses the stop of a process by an actor that may not stop it.
     *
     * @param  string  $name  the name the process has on the screens
     * @return self
     */
    public static function notStoppable(string $name): self
    {
        return new self(
            'process.not_stoppable',
            __('core.engine.shell.process_refused.not_stoppable', ['name' => $name]),
        );
    }

    /**
     * Refuses a background process of an agent with no run of its own working now.
     */
    public static function noActiveRun(): self
    {
        return new self('process.no_active_run', __('core.engine.shell.process_refused.no_active_run'));
    }

    /**
     * Refuses a background process its launcher cannot start now, for the reason the launcher gives.
     */
    public static function notReady(string $reason): self
    {
        return new self('process.not_ready', $reason);
    }
}
