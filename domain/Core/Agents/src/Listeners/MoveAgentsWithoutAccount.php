<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Listeners;

use App\Engine\Drivers\Accounts\Events\AccountCreated;
use App\Engine\Drivers\Accounts\Events\AccountDeleted;
use App\Engine\Drivers\Accounts\Events\AccountUpdated;
use Domain\Core\Agents\Support\AccountlessAgentMover;
use Domain\Core\Agents\Support\AgentsWithoutAccount;

/**
 * Moves the agents of a deleted account to the newest other account of its provider, at once or as soon as one is
 * connected.
 */
final readonly class MoveAgentsWithoutAccount
{
    public function __construct(private AccountlessAgentMover $mover, private AgentsWithoutAccount $agents) {}

    /**
     * Moves the agents whose account is gone, each to the newest account its users may use; one without such an account
     * stays as it is.
     */
    public function handle(AccountCreated|AccountUpdated|AccountDeleted $event): void
    {
        if (! $this->agents->query()->exists()) {
            return;
        }

        $this->mover->moveTo($event->provider);
    }
}
