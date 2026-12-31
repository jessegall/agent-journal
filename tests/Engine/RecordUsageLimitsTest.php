<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Drivers\Accounts\Commands\RecordUsageLimits\RecordUsageLimitsCommand;
use App\Engine\Drivers\Accounts\Data\RecordUsageLimitsData;
use App\Engine\Drivers\Accounts\Data\UsageLimitData;
use App\Engine\Drivers\Accounts\Events\AccountUsageLimitsRecorded;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Options\Option;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RecordUsageLimitsCommand::class)]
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

    public function test_an_older_report_that_comes_in_late_changes_nothing_and_almost_full_is_not_full(): void
    {
        $this->actor();

        $accountId = $this->codexAccount('Work');
        $older = $this->limit(300, 40);

        $this->travel(1)->minutes();

        $this->recordLimits($accountId, $this->limit(300, 99.6));
        $this->recordLimits($accountId, $older);

        $account = Account::query()->findOrFail($accountId);

        $this->assertSame([99], array_column($account->usage_limits->all(), 'usedPercent'));
        $this->assertFalse($account->isUsedUp());

        $this->recordLimits($accountId, $this->limit(300, 100));

        $this->assertTrue(Account::query()->findOrFail($accountId)->isUsedUp());
    }

    public function test_a_limit_of_one_model_stands_beside_that_of_the_account_and_stops_only_that_model(): void
    {
        $this->actor();

        $accountId = $this->codexAccount('Work');

        $this->recordLimits($accountId, $this->limit(300, 40), $this->limit(10080, 20));
        $this->recordLimits($accountId, $this->limit(10080, 100, 'Opus'));

        $account = Account::query()->findOrFail($accountId);
        $limits = $account->usage_limits->toCollection();

        $this->assertSame([40, 20, 100], $limits->pluck('usedPercent')->all());
        $this->assertSame(
            ['', '', 'Opus'],
            $limits->map(static fn (UsageLimitData $limit): string => $limit->model->getOrElse(''))->all(),
        );
        $this->assertFalse($account->isUsedUp());

        $this->recordLimits($accountId, $this->limit(10080, 30));

        $this->assertSame(
            [40, 30, 100],
            Account::query()->findOrFail($accountId)->usage_limits->toCollection()->pluck('usedPercent')->all(),
        );
    }

    /**
     * A limit of so many minutes that starts again in an hour, of one model when it is named.
     */
    private function limit(int $windowMinutes, float $usedPercent, string $model = ''): UsageLimitData
    {
        $resetsAt = now()->addHour()->getTimestamp();

        return UsageLimitData::ofReport($windowMinutes, $usedPercent, $resetsAt, Option::fromValue($model));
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
