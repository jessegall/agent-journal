<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * A driver run refused what was requested of it.
 */
final class DriverRunRefused extends DomainRefusal
{
    /**
     * Refuses to stop a run that has already ended.
     */
    public static function ended(string $runId): self
    {
        return new self('driver_run.ended', __('core.engine.sessions.driver_run_refused.ended', ['run_id' => $runId]));
    }

    /**
     * Refuses to stop a turn that is over, as the run works on another one or on none.
     */
    public static function turnEnded(): self
    {
        return new self('driver_run.turn_ended', __('core.engine.sessions.driver_run_refused.turn_ended'));
    }

    /**
     * Refuses a hook call sent under the name of another call of the run.
     */
    public static function hookNameInUse(string $key): self
    {
        $message = __('core.engine.sessions.driver_run_refused.hook_name_in_use', ['key' => $key]);

        return new self('driver_run.hook_name_in_use', $message);
    }
}
