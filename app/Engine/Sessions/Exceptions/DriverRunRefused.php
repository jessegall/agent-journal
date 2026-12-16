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
}
