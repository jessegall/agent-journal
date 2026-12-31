<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Accounts\Commands\RecordAccountUsage\RecordAccountUsageCommand;
use App\Engine\Drivers\Accounts\Commands\RecordUsageLimits\RecordUsageLimitsCommand;
use App\Engine\Drivers\Accounts\Data\RecordAccountUsageData;
use App\Engine\Drivers\Accounts\Data\RecordUsageLimitsData;
use App\Engine\Drivers\Accounts\Dto\UsageReceipt;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Dto\TurnUsage;
use App\Engine\Options\Some;

/**
 * Records what a run without a terminal on the user's machine reports of the account it ran on.
 */
final readonly class RunUsageRecorder
{
    /**
     * How long the same limits stand before they are recorded again, in minutes.
     */
    private const int REPORT_MINUTES = 5;

    public function __construct(private CommandBus $commands) {}

    /**
     * Records the limits that are new, and the tokens of the turn once.
     */
    public function record(string $accountId, string $runId, string $turn, TurnUsage $usage): void
    {
        foreach (Account::query()->whereKey($accountId)->option() as $account) {
            $this->recordLimits($account, $usage);

            foreach ($usage->tokens as $tokens) {
                $this->commands->dispatch(new RecordAccountUsageCommand(
                    $account->id,
                    RecordAccountUsageData::new($tokens),
                    new Some(new UsageReceipt("run:{$runId}:{$turn}", now())),
                ));
            }
        }
    }

    /**
     * Records the limits unless the account shows the same ones from a moment ago.
     */
    private function recordLimits(Account $account, TurnUsage $usage): void
    {
        if ($usage->limits === []) {
            return;
        }

        $report = RecordUsageLimitsData::new($usage->limits);

        if ($account->hasUsageReportSince(now()->subMinutes(self::REPORT_MINUTES)) && ! $account->showsOtherThan($report)) {
            return;
        }

        $this->commands->dispatch(new RecordUsageLimitsCommand($account->id, $report));
    }
}
