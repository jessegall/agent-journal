<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Commands\DeleteAccount;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Drivers\Accounts\Models\Account;

/**
 * Deletes an account and the login the journal holds for it.
 *
 * @extends Command<null>
 */
#[InternalCommand]
final readonly class DeleteAccountCommand extends Command
{
    public function __construct(
        #[Target(Account::class)]
        public string $accountId,
    ) {}
}
