<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Commands\CreateAccount;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Command;
use App\Engine\Drivers\Accounts\Data\CreateAccountData;

/**
 * Makes a provider login the journal holds an account.
 */
final readonly class CreateAccountCommand extends Command
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorId,
        public string $accountId,
        public CreateAccountData $data,
    ) {}
}
