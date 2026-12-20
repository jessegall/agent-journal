<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Commands\UpdateAccount;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Drivers\Accounts\Data\UpdateAccountData;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Accounts\Resources\AccountResource;

/**
 * Renames an account.
 *
 * @extends Command<AccountResource>
 */
#[InternalCommand]
final readonly class UpdateAccountCommand extends Command
{
    public function __construct(
        #[Target(Account::class)]
        public string $accountId,
        public UpdateAccountData $data,
    ) {}
}
