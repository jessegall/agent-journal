<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Commands\RecordUsageLimits;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Drivers\Accounts\Data\RecordUsageLimitsData;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Accounts\Resources\AccountResource;

/**
 * Records what an account's driver reported of its subscription.
 *
 * @extends Command<AccountResource>
 */
#[InternalCommand]
final readonly class RecordUsageLimitsCommand extends Command
{
    public function __construct(
        #[Target(Account::class)]
        public string $accountId,
        public RecordUsageLimitsData $data,
    ) {}
}
