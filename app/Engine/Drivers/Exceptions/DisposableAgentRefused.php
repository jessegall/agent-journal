<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * A question that a disposable agent cannot be asked.
 */
final class DisposableAgentRefused extends DomainRefusal
{
    /**
     * Refuses a question when no account that may be used for it can answer.
     */
    public static function noAccount(): self
    {
        return new self('disposable_agent.no_account', __('core.engine.drivers.disposable_agents.refused.no_account'));
    }
}
