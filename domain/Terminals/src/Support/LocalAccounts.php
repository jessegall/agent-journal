<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Accounts\AccountFilters;
use App\Engine\Drivers\Accounts\Commands\CreateLocalAccount\CreateLocalAccountCommand;
use App\Engine\Drivers\Accounts\Contracts\AccountsApi;
use App\Engine\Drivers\Accounts\Data\CreateLocalAccountData;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use Illuminate\Support\Str;

/**
 * The accounts of users for the logins of their drivers on their own machine.
 */
final readonly class LocalAccounts
{
    public function __construct(
        private CommandBus $commands,
        private CurrentActor $current,
        private AccountsApi $accounts,
    ) {}

    /**
     * The id of the user's account for the driver's login, made when they have none yet.
     */
    public function idFor(string $ownerId, AccountProvider $provider): string
    {
        foreach ($this->accounts->findFirst(AccountFilters::localOf($ownerId, $provider)) as $account) {
            return $account->id;
        }

        $accountId = (string) Str::ulid();
        $command = new CreateLocalAccountCommand($accountId, CreateLocalAccountData::new($provider));

        $this->current->actingAs($ownerId, fn (): mixed => $this->commands->dispatch($command));

        return $accountId;
    }
}
