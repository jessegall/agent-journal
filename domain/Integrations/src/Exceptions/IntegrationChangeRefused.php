<?php

declare(strict_types=1);

namespace Domain\Integrations\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Thrown when a change an agent prepared cannot be made or decided.
 */
final class IntegrationChangeRefused extends DomainRefusal
{
    /**
     * A change that was decided already, or not in time.
     */
    public static function decided(): self
    {
        return new self('integration_change.decided', __('integrations.change_refused.decided'));
    }

    /**
     * Another change while the agent's last one still waits.
     */
    public static function alreadyWaiting(string $changeId): self
    {
        return new self(
            'integration_change.already_waiting',
            __('integrations.change_refused.already_waiting', ['change' => $changeId]),
        );
    }
}
