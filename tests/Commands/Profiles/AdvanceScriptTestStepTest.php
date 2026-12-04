<?php

declare(strict_types=1);

namespace Tests\Commands\Profiles;

use App\Bus\Contracts\JournalCommands;
use App\Bus\Enums\CommandEntry;
use App\Profiles\Data\ProfileKey;
use App\Scripts\Commands\AdvanceScriptTestStep\AdvanceScriptTestStepCommand;
use App\Scripts\Commands\RunScriptTest\RunScriptTestCommand;
use App\Scripts\Data\ScriptScenario;
use App\Scripts\Data\ScriptScenarioStep;
use App\Scripts\Jobs\AdvanceScriptTest;
use App\Scripts\Models\ScriptTestRun;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

#[TestsCommand(AdvanceScriptTestStepCommand::class)]
final class AdvanceScriptTestStepTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_it_commits_one_recorded_hook_and_stops_at_the_end(): void
    {
        Queue::fake([AdvanceScriptTest::class]);
        $this->journal->owner()->installProfiles();
        $scenario = new ScriptScenario('claude-code', [new ScriptScenarioStep('stop')]);
        $run = $this->journal->asOwner(new RunScriptTestCommand(ProfileKey::fromString('agent'), 0, $scenario));
        $pending = ScriptTestRun::findLockedById($run->id);
        $target = $pending->frame->target();
        $journal = $this->app->make(JournalCommands::class);

        $first = new AdvanceScriptTestStepCommand($run->id);
        $this->assertTrue($journal->runAsJournal(CommandEntry::DriverWorker, 'script rehearsal', $first));

        $next = new AdvanceScriptTestStepCommand($run->id);
        $this->assertFalse($journal->runAsJournal(CommandEntry::DriverWorker, 'script rehearsal', $next));

        $stored = ScriptTestRun::findLockedById($run->id);
        $this->assertTrue($target->isSameAs($stored->frame->target()));
        $this->assertSame(2, $stored->frame->nextOrdinal);
        $this->assertCount(1, $stored->asResource()->results);
    }
}
