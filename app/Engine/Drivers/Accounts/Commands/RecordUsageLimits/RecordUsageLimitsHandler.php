<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Commands\RecordUsageLimits;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Accounts\Data\RecordUsageLimitsData;
use App\Engine\Drivers\Accounts\Models\Account;

#[Handles(RecordUsageLimitsCommand::class)]
final readonly class RecordUsageLimitsHandler extends CommandHandler
{
    /**
     * Stores the subscription and its limits on the account.
     */
    public function handle(Account $account, RecordUsageLimitsData $data): Account
    {
        $account->recordUsageLimits($data);

        return $account;
    }
}
