<?php

declare(strict_types=1);

namespace Domain\Integrations\Events;

use App\Bus\Results\DefersUntilCommit;
use Domain\Integrations\Contracts\IntegrationAccountEvent;

/**
 * An owner connected an account, or replaced the credential of one already connected.
 */
final readonly class IntegrationAccountConnected implements IntegrationAccountEvent
{
    use DefersUntilCommit;

    public function __construct(public string $accountId) {}
}
