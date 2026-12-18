<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Commands\CreateLocalAccount;

use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Drivers\Accounts\Data\CreateLocalAccountData;
use App\Engine\Drivers\Accounts\Resources\AccountResource;

/**
 * Creates the actor's local account for a program: the login on their own machine, which the journal does not hold.
 *
 * @extends Command<AccountResource>
 */
final readonly class CreateLocalAccountCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        public string $accountId,
        public CreateLocalAccountData $data,
    ) {}
}
