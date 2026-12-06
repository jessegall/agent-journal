<?php

declare(strict_types=1);

namespace Tests\Commands\Scripts;

use App\Profiles\ProfileKey;
use App\Scripts\Commands\CancelScriptTest\CancelScriptTestCommand;
use App\Scripts\Commands\RunScriptTest\RunScriptTestCommand;
use App\Scripts\Data\ScriptScenario;
use App\Scripts\Data\ScriptScenarioStep;
use App\Scripts\Jobs\AdvanceScriptTest;
use App\Scripts\Models\ScriptTestRun;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

#[TestsCommand(CancelScriptTestCommand::class)]
final class CancelScriptTestTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_cancelled_run_retains_its_pinned_source(): void
    {
        Queue::fake([AdvanceScriptTest::class]);
        $this->journal->owner()->installProfiles();
        $profile = ProfileKey::fromString('agent');
        $scenario = new ScriptScenario('claude-code', [new ScriptScenarioStep('stop')]);
        $run = $this->journal->asOwner(
            new RunScriptTestCommand($profile, workingVersion: 0, scenario: $scenario),
        )->get();
        $started = ScriptTestRun::locked()->findOrFail($run->id)->asResource();

        $this->journal->asOwner(new CancelScriptTestCommand(profile: $profile, runId: $run->id));

        $cancelled = ScriptTestRun::locked()->findOrFail($run->id)->asResource();
        $this->assertTrue($cancelled->isCancelled);
        $this->assertSame($started->source, $cancelled->source);
    }
}
