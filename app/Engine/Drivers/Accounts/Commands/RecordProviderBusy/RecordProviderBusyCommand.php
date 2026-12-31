<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Commands\RecordProviderBusy;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Drivers\Accounts\Data\RecordProviderBusyData;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Accounts\Resources\AccountResource;

/**
 * Records whether the provider keeps a turn on the account waiting.
 *
 * @extends Command<AccountResource>
 */
#[InternalCommand]
final readonly class RecordProviderBusyCommand extends Command
{
    public function __construct(
        #[Target(Account::class)]
        public string $accountId,
        public RecordProviderBusyData $data,
    ) {}
}
