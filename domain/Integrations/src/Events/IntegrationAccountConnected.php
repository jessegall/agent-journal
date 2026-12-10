<?php

declare(strict_types=1);

namespace Domain\Integrations\Events;

use App\Deprecated\Accounts\Concerns\ChangesAccountChoices;
use Domain\Integrations\Contracts\IntegrationAccountEvent;

/**
 * An owner connected an account, or replaced the credential of one already connected.
 *
 * @deprecated
 */
final readonly class IntegrationAccountConnected implements IntegrationAccountEvent
{
    use ChangesAccountChoices;

    public function __construct(public string $accountId) {}
}
