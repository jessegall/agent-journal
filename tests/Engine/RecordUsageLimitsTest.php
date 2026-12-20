<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Drivers\Accounts\Commands\RecordUsageLimits\RecordUsageLimitsCommand;
use App\Engine\Drivers\Accounts\Data\RecordUsageLimitsData;
use App\Engine\Drivers\Accounts\Data\UsageLimitData;
use App\Engine\Drivers\Accounts\Events\AccountUsageLimitsRecorded;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;

#[CommandTest(RecordUsageLimitsCommand::class)]
final class RecordUsageLimitsTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_the_account_holds_its_subscription_and_the_newest_report_of_each_limit(): void
    {
        $this->actor();

        $accountId = $this->codexAccount('Work');

        $this->recordEvents();

        $this->recordLimits($accountId, $this->limit(10080, 30), $this->limit(300, 60));
        $this->recordLimits($accountId, $this->limit(300, 75.6));

        $account = Account::query()->findOrFail($accountId);

        $this->assertSame('plus', $account->subscription->get());

        $actual = array_column($account->usage_limits->all(), 'usedPercent', 'windowMinutes');

        $this->assertSame(
            [
                300 => 76,
                10080 => 30,
            ],
            $actual,
        );

        $this->assertRaised(AccountUsageLimitsRecorded::class);
    }

    /**
     * A limit of so many minutes that starts again in an hour.
     */
    private function limit(int $windowMinutes, float $usedPercent): UsageLimitData
    {
        $resetsAt = now()->addHour()->getTimestamp();

        return UsageLimitData::ofReport($windowMinutes, $usedPercent, $resetsAt);
    }

    /**
     * Records a report of the account's driver, on the Plus subscription.
     */
    private function recordLimits(string $accountId, UsageLimitData ...$limits): void
    {
        $data = RecordUsageLimitsData::new(array_values($limits), 'plus');

        $this->dispatch(new RecordUsageLimitsCommand($accountId, $data));
    }
}
