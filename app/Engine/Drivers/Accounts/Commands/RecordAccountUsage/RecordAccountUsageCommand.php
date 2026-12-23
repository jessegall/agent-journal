<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Commands\RecordAccountUsage;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Drivers\Accounts\Data\RecordAccountUsageData;
use App\Engine\Drivers\Accounts\Dto\UsageReceipt;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Accounts\Resources\AccountResource;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * Adds the tokens a turn or one answer used to its account's week, once for each measurement with a receipt.
 *
 * @extends Command<AccountResource>
 */
#[InternalCommand]
final readonly class RecordAccountUsageCommand extends Command
{
    /**
     * @param  string  $accountId
     * @param  RecordAccountUsageData  $data
     * @param  Option<UsageReceipt>  $receipt  which measurement it is; none for one that is never sent again
     */
    public function __construct(
        #[Target(Account::class)]
        public string $accountId,
        public RecordAccountUsageData $data,
        public Option $receipt = new None(),
    ) {}
}
