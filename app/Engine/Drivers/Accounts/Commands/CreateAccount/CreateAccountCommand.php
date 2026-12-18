<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Commands\CreateAccount;

use App\Engine\Bus\Command;
use App\Engine\Drivers\Accounts\Data\CreateAccountData;
use App\Engine\Drivers\Accounts\Resources\AccountResource;

/**
 * Makes a provider login the journal holds an account.
 *
 * @extends Command<AccountResource>
 */
final readonly class CreateAccountCommand extends Command
{
    public function __construct(
        public string $accountId,
        public CreateAccountData $data,
    ) {}
}
