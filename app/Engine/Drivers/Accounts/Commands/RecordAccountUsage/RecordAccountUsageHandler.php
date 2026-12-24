<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Commands\RecordAccountUsage;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Accounts\Data\RecordAccountUsageData;
use App\Engine\Drivers\Accounts\Dto\UsageReceipt;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Accounts\UsageReceiptLog;
use Carbon\CarbonInterface;

#[Handles(RecordAccountUsageCommand::class)]
final readonly class RecordAccountUsageHandler extends CommandHandler
{
    public function __construct(private UsageReceiptLog $receipts) {}

    /**
     * Adds the tokens to the account's week; a measurement that was added before adds nothing.
     */
    public function handle(RecordAccountUsageCommand $command, Account $account, RecordAccountUsageData $data): Account
    {
        foreach ($command->receipt as $receipt) {
            if (! $this->receipts->keep($account->id, $receipt, $data->usedTokens)) {
                return $account;
            }
        }

        $measuredAt = $command->receipt->map(
            static fn (UsageReceipt $receipt): CarbonInterface => $receipt->measuredAt,
        );

        $account->recordUsage($data, $measuredAt->getOrElse(now()));

        return $account;
    }
}
