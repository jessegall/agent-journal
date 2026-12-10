<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Commands;

use App\Deprecated\Sessions\Support\StartProfileKey;
use Domain\Profiles\Commands\RunScriptTest\RunScriptTestCommand;
use Domain\Scripts\Commands\CancelScriptTestRun\CancelScriptTestRunCommand;
use Domain\Scripts\Data\ScriptScenario;
use Domain\Scripts\Data\ScriptScenarioStep;
use Domain\Scripts\Jobs\AdvanceScriptTest;
use Domain\Scripts\Resolvers\ScriptTestRunResolver;
use Illuminate\Support\Facades\Queue;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * Cancelling a script test run marks it cancelled.
 */
#[TestsCommand(CancelScriptTestRunCommand::class)]
final class CancelScriptTestRunTest extends TestCase
{
    use RefreshHookDatabase;

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside();
    }

    public function test_the_run_is_cancelled(): void
    {
        Queue::fake([AdvanceScriptTest::class]);
        $this->journal->owner()->installProfiles();
        $profile = StartProfileKey::fromString('agent');
        $scenario = new ScriptScenario('claude-code', [new ScriptScenarioStep('stop')]);
        $run = $this->journal->asOwner(
            new RunScriptTestCommand($profile, workingVersion: 0, scenario: $scenario),
        )->get();

        $this->journal->asOwner(new CancelScriptTestRunCommand($run->id));

        $this->assertTrue(ScriptTestRunResolver::one($run->id)->resolve()->asResource()->isCancelled);
    }
}
