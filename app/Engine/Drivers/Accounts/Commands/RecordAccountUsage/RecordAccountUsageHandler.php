<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Commands\RecordAccountUsage;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Accounts\Data\RecordAccountUsageData;
use App\Engine\Drivers\Accounts\Models\Account;

#[Handles(RecordAccountUsageCommand::class)]
final readonly class RecordAccountUsageHandler extends CommandHandler
{
    /**
     * Adds the turn's tokens to the account's week.
     */
    public function handle(Account $account, RecordAccountUsageData $data): Account
    {
        $account->recordUsage($data);

        return $account;
    }
}
