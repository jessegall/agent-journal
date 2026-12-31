<?php

declare(strict_types=1);

namespace App\Engine\Updates\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Thrown when an update cannot be requested.
 */
final class UpdateRefused extends DomainRefusal
{
    /**
     * The refusal to request an update while one runs.
     */
    public static function alreadyRunning(): self
    {
        return new self('update.already_running', __('core.engine.updates.update_refused.already_running'));
    }

    /**
     * The refusal to take over a change of an extension that was stopped or that another one replaced.
     */
    public static function changeStopped(): self
    {
        return new self('update.change_stopped', __('core.engine.updates.update_refused.change_stopped'));
    }
}
