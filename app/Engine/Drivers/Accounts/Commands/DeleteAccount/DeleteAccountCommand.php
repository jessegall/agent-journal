<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Commands\DeleteAccount;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Drivers\Accounts\Models\Account;

/**
 * Deletes an account; its login stays in its folder.
 */
final readonly class DeleteAccountCommand extends Command
{
    public function __construct(
        #[Target(Account::class)]
        public string $accountId,
    ) {}
}
