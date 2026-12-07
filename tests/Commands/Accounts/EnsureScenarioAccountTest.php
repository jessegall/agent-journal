<?php

declare(strict_types=1);

namespace Tests\Commands\Accounts;

use App\Accounts\Commands\EnsureScenarioAccount\EnsureScenarioAccountCommand;
use App\Accounts\Models\Account;
use App\Bus\Enums\CommandEntry;
use App\Drivers\Scenario\ScenarioDriver;
use App\Support\Files\Enums\RootFolder;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\Files\UsesTemporaryRootFolders;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * A local app is given the Scenario replay account, signed in, once: asking again makes no second one.
 */
#[TestsCommand(EnsureScenarioAccountCommand::class)]
final class EnsureScenarioAccountTest extends TestCase
{
    use RefreshHookDatabase;
    use UsesTemporaryRootFolders;

    protected function setUp(): void
    {
        parent::setUp();

        config(['journal.drivers' => [ScenarioDriver::class, ...config('journal.drivers')]]);
        config(['routines.enabled' => true, 'journal.accounts.agent_user' => posix_geteuid()]);
        $this->useTemporaryFolderFor(RootFolder::Accounts);
        $this->journal->owner();
        Queue::fake();
    }

    public function test_the_replay_account_is_signed_in_once(): void
    {
        $this->journal->runAtTrustedEntry(
            CommandEntry::HostControl,
            'scenario account',
            new EnsureScenarioAccountCommand(),
        );
        $this->journal->runAtTrustedEntry(
            CommandEntry::HostControl,
            'scenario account',
            new EnsureScenarioAccountCommand(),
        );

        $this->assertDatabaseHas('accounts', ['driver' => ScenarioDriver::KEY]);
        $this->assertDatabaseCount('accounts', 1);
    }
}
