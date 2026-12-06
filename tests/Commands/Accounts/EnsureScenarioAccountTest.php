<?php

declare(strict_types=1);

namespace Tests\Commands\Accounts;

use App\Accounts\Commands\EnsureScenarioAccount\EnsureScenarioAccountCommand;
use App\Accounts\Models\Account;
use App\Bus\Enums\CommandEntry;
use App\Drivers\DriverKey;
use App\Drivers\Scenario\ScenarioDriver;
use App\Resolvers\Accounts\AccountResolver;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * A local app is given the Scenario replay account, signed in, once: asking again makes no second one.
 */
#[TestsCommand(EnsureScenarioAccountCommand::class)]
final class EnsureScenarioAccountTest extends TestCase
{
    use RefreshHookDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['journal.drivers' => [ScenarioDriver::class, ...config('journal.drivers')]]);
        $this->journal->owner();
        Queue::fake();
    }

    public function test_the_replay_account_is_signed_in_once(): void
    {
        $this->journal->runAsJournal(CommandEntry::HostControl, 'scenario account', new EnsureScenarioAccountCommand());
        $this->journal->runAsJournal(CommandEntry::HostControl, 'scenario account', new EnsureScenarioAccountCommand());

        $this->assertTrue(AccountResolver::hasAnyFor(DriverKey::fromString(ScenarioDriver::KEY))->resolve());
        $this->assertDatabaseCount('accounts', 1);
    }
}
