<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Commands\RecordProviderBusy;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Accounts\Data\RecordProviderBusyData;
use App\Engine\Drivers\Accounts\Models\Account;

#[Handles(RecordProviderBusyCommand::class)]
final readonly class RecordProviderBusyHandler extends CommandHandler
{
    /**
     * Stores on the account whether its provider is busy.
     */
    public function handle(Account $account, RecordProviderBusyData $data): Account
    {
        $account->recordProviderBusy($data);

        return $account;
    }
}
