<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use Domain\Core\Agents\Commands\MoveAgentsToAccount\MoveAgentsToAccountCommand;

/**
 * Moves the agents whose account is gone to another account of its provider.
 */
final readonly class AccountlessAgentMover
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Moves them each to the newest account of the provider its users may use; one without such an account stays.
     */
    public function moveTo(AccountProvider $provider): void
    {
        foreach (Account::query()->heldFor($provider)->newestFirst()->get() as $account) {
            $this->commands->dispatch(new MoveAgentsToAccountCommand($account->id));
        }
    }
}
