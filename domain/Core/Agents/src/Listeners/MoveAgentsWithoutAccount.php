<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Accounts\Events\AccountCreated;
use App\Engine\Drivers\Accounts\Events\AccountDeleted;
use App\Engine\Drivers\Accounts\Events\AccountUpdated;
use App\Engine\Drivers\Accounts\Models\Account;
use Domain\Core\Agents\Commands\MoveAgentsToAccount\MoveAgentsToAccountCommand;
use Domain\Core\Agents\Models\Agent;

/**
 * Moves the agents of a deleted account to the newest other account of its provider, at once or as soon as one is
 * connected.
 */
final readonly class MoveAgentsWithoutAccount
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Moves the agents whose account is gone, each to the newest account its users may use; one without such an account
     * stays as it is.
     */
    public function handle(AccountCreated|AccountUpdated|AccountDeleted $event): void
    {
        $accountIds = Account::query()->pluck('id')->values()->all();

        if (! Agent::query()->outsideAccounts($accountIds)->exists()) {
            return;
        }

        foreach (Account::query()->heldFor($event->provider)->newestFirst()->get() as $found) {
            $this->commands->dispatch(new MoveAgentsToAccountCommand($found->id));
        }
    }
}
