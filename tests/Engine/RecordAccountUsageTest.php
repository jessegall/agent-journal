<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Drivers\Accounts\Commands\RecordAccountUsage\RecordAccountUsageCommand;
use App\Engine\Drivers\Accounts\Data\RecordAccountUsageData;
use App\Engine\Drivers\Accounts\Dto\UsageReceipt;
use App\Engine\Drivers\Accounts\Events\AccountUsageRecorded;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Options\Some;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(RecordAccountUsageCommand::class)]
final class RecordAccountUsageTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_the_tokens_of_turns_in_one_week_add_up(): void
    {
        $this->actor();

        $accountId = $this->codexAccount('Work');

        $this->recordEvents();

        $this->record($accountId, 1200);
        $this->record($accountId, 300);

        $this->assertSame(1500, Account::query()->findOrFail($accountId)->currentWeekTokens());
        $this->assertRaised(AccountUsageRecorded::class);
    }

    public function test_a_new_week_starts_from_the_tokens_of_its_first_turn(): void
    {
        $this->actor();

        $accountId = $this->codexAccount('Work');

        $this->record($accountId, 1200);

        $this->travel(1)->weeks();

        $this->assertSame(0, Account::query()->findOrFail($accountId)->currentWeekTokens());

        $this->record($accountId, 40);

        $this->assertSame(40, Account::query()->findOrFail($accountId)->currentWeekTokens());
    }

    public function test_a_measurement_that_comes_twice_counts_once_and_one_of_last_week_not_in_this_week(): void
    {
        $this->actor();

        $accountId = $this->codexAccount('Work');
        $data = RecordAccountUsageData::new(300);
        $receipt = new Some(new UsageReceipt('answer-1', now()));
        $late = new Some(new UsageReceipt('answer-2', now()->subWeek()));

        $this->dispatch(new RecordAccountUsageCommand($accountId, $data, $receipt));
        $this->dispatch(new RecordAccountUsageCommand($accountId, $data, $receipt));
        $this->dispatch(new RecordAccountUsageCommand($accountId, $data, $late));

        $this->assertSame(300, Account::query()->findOrFail($accountId)->currentWeekTokens());
        $this->assertDatabaseCount('account_usage_receipts', 2);
    }

    /**
     * Records the tokens of one turn on the account.
     */
    private function record(string $accountId, int $usedTokens): void
    {
        $data = RecordAccountUsageData::new($usedTokens);

        $this->dispatch(new RecordAccountUsageCommand($accountId, $data));
    }
}
