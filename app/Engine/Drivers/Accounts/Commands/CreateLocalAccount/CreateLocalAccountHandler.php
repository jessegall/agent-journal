<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Commands\CreateLocalAccount;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Accounts\Data\CreateLocalAccountData;
use App\Engine\Drivers\Accounts\Models\Account;

#[Handles(CreateLocalAccountCommand::class)]
final readonly class CreateLocalAccountHandler extends CommandHandler
{
    /**
     * Creates the actor's local account for the program.
     */
    public function handle(CreateLocalAccountCommand $command, Actor $actor, CreateLocalAccountData $data): Account
    {
        return Account::createLocal($command->accountId, $actor, $data->provider);
    }
}
