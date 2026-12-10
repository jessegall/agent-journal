<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Accounts;

use App\Deprecated\Accounts\Commands\EnsureScenarioAccount\EnsureScenarioAccountCommand;
use App\Deprecated\Drivers\Scenario\ScenarioDriver;
use App\Deprecated\Support\Files\Enums\RootFolder;
use Illuminate\Support\Facades\Queue;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\Files\UsesTemporaryRootFolders;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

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
        $this->journal->asSystem(new EnsureScenarioAccountCommand(),
            'scenario account',
        );
        $this->journal->asSystem(new EnsureScenarioAccountCommand(),
            'scenario account',
        );

        $this->assertDatabaseHas('accounts', ['driver' => ScenarioDriver::KEY]);
        $this->assertDatabaseCount('accounts', 1);
    }
}
