<?php

declare(strict_types=1);

namespace Domain\Integrations\Events;

use App\Deprecated\Accounts\Concerns\ChangesAccountChoices;
use Domain\Integrations\Contracts\IntegrationAccountEvent;

/**
 * An owner disconnected an account: the journal reads nothing more with it.
 *
 * @deprecated
 */
final readonly class IntegrationAccountDisconnected implements IntegrationAccountEvent
{
    use ChangesAccountChoices;

    public function __construct(public string $accountId) {}
}
