<?php

declare(strict_types=1);

namespace Tests\Commands\Scripts;

use App\Profiles\ProfileKey;
use App\Resolvers\Scripts\ScriptTestRunResolver;
use App\Scripts\Commands\CancelScriptTestRun\CancelScriptTestRunCommand;
use App\Scripts\Commands\RunScriptTest\RunScriptTestCommand;
use App\Scripts\Data\ScriptScenario;
use App\Scripts\Data\ScriptScenarioStep;
use App\Scripts\Jobs\AdvanceScriptTest;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * Cancelling a script test run marks it cancelled.
 */
#[TestsCommand(CancelScriptTestRunCommand::class)]
final class CancelScriptTestRunTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_run_is_cancelled(): void
    {
        Queue::fake([AdvanceScriptTest::class]);
        $this->journal->owner()->installProfiles();
        $profile = ProfileKey::fromString('agent');
        $scenario = new ScriptScenario('claude-code', [new ScriptScenarioStep('stop')]);
        $run = $this->journal->asOwner(
            new RunScriptTestCommand($profile, workingVersion: 0, scenario: $scenario),
        )->get();

        $this->journal->asOwner(new CancelScriptTestRunCommand($run->id));

        $this->assertTrue(ScriptTestRunResolver::one($run->id)->resolve()->asResource()->isCancelled);
    }
}
