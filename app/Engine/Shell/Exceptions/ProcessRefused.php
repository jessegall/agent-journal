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
     */
    public static function finished(string $processId): self
    {
        return new self(
            'process.finished',
            __('core.engine.shell.process_refused.finished', ['process_id' => $processId]),
        );
    }

    /**
     * Refuses to change a shell command its driver moved to the background, which the agent did not start as a process.
     */
    public static function notStartedByTool(string $processId): self
    {
        return new self(
            'process.not_started_by_tool',
            __('core.engine.shell.process_refused.not_started_by_tool', ['process_id' => $processId]),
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
