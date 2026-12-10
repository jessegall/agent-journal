<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Commands;

use App\Deprecated\Http\Enums\PageData;
use App\Deprecated\Sessions\Support\StartProfileKey;
use Domain\Profiles\Commands\CancelScriptTest\CancelScriptTestCommand;
use Domain\Profiles\Commands\RunScriptTest\RunScriptTestCommand;
use Domain\Profiles\Tests\TestCase;
use Domain\Scripts\Data\ScriptScenario;
use Domain\Scripts\Data\ScriptScenarioStep;
use Domain\Scripts\Events\ScriptTestProgressed;
use Domain\Scripts\Events\ScriptTestQueued;
use Domain\Scripts\Jobs\AdvanceScriptTest;
use Domain\Scripts\Models\ScriptTestRun;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;

#[TestsCommand(CancelScriptTestCommand::class)]
final class CancelScriptTestTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_cancelled_run_retains_its_pinned_source(): void
    {
        Queue::fake([AdvanceScriptTest::class]);
        $this->journal->owner()->installProfiles();
        $profile = StartProfileKey::fromString('agent');
        $scenario = new ScriptScenario('claude-code', [new ScriptScenarioStep('stop')]);
        $run = $this->journal->asOwner(
            new RunScriptTestCommand($profile, workingVersion: 0, scenario: $scenario),
        )->get();
        $started = ScriptTestRun::locked()->findOrFail($run->id)->asResource();

        $this->journal->asOwner(new CancelScriptTestCommand(profile: $profile, runId: $run->id));

        $cancelled = ScriptTestRun::locked()->findOrFail($run->id)->asResource();
        $this->assertTrue($cancelled->isCancelled);
        $this->assertSame($started->scriptSource->text, $cancelled->scriptSource->text);
    }

    public function test_queuing_and_cancelling_a_test_notify_only_the_editor_of_the_tested_profile(): void
    {
        Queue::fake([AdvanceScriptTest::class]);
        Event::fake([ScriptTestQueued::class, ScriptTestProgressed::class]);
        $this->journal->owner()->installProfiles();
        $profile = StartProfileKey::fromString('agent');
        $scenario = new ScriptScenario('claude-code', [new ScriptScenarioStep('stop')]);
        $run = $this->journal->asOwner(
            new RunScriptTestCommand($profile, workingVersion: 0, scenario: $scenario),
        )->get();

        $this->journal->asOwner(new CancelScriptTestCommand(profile: $profile, runId: $run->id));

        $name = PageData::ScriptTests->eventNameFor('agent');
        Event::assertDispatched(
            ScriptTestQueued::class,
            fn (ScriptTestQueued $queued) => $queued->eventName() === $name,
        );
        Event::assertDispatched(
            ScriptTestProgressed::class,
            fn (ScriptTestProgressed $progressed) => $progressed->eventName() === $name,
        );
    }
}
