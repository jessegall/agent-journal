<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Commands\CreateLocalAccount;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Drivers\Accounts\Data\CreateLocalAccountData;

/**
 * Creates the actor's local account for a program: the login on their own machine, which the journal does not hold.
 */
final readonly class CreateLocalAccountCommand extends Command implements AuthenticatedCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $authenticatedActorId,
        public string $accountId,
        public CreateLocalAccountData $data,
    ) {}
}
