<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Commands\RecordAccountUsage;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Drivers\Accounts\Data\RecordAccountUsageData;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Accounts\Resources\AccountResource;

/**
 * Adds the tokens a turn used to its account's week.
 *
 * @extends Command<AccountResource>
 */
#[InternalCommand]
final readonly class RecordAccountUsageCommand extends Command
{
    public function __construct(
        #[Target(Account::class)]
        public string $accountId,
        public RecordAccountUsageData $data,
    ) {}
}
