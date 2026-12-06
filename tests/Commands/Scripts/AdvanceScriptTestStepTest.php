<?php

declare(strict_types=1);

namespace Tests\Commands\Scripts;

use App\Bus\Contracts\JournalCommandDispatcher;
use App\Bus\Enums\CommandEntry;
use App\Profiles\ProfileKey;
use App\Scripts\Commands\AdvanceScriptTestStep\AdvanceScriptTestStepCommand;
use App\Scripts\Commands\RunScriptTest\RunScriptTestCommand;
use App\Scripts\Data\ScriptScenario;
use App\Scripts\Data\ScriptScenarioStep;
use App\Scripts\Data\ScriptSource;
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
        $run = $this->journal->asOwner(
            new RunScriptTestCommand(ProfileKey::fromString('agent'), workingVersion: 0, scenario: $scenario),
        )->get();
        $pending = ScriptTestRun::locked()->findOrFail($run->id);
        $target = $pending->frame->target();
        $journal = $this->app->make(JournalCommandDispatcher::class);

        $first = new AdvanceScriptTestStepCommand($run->id);
        $this->assertTrue($journal->runAsJournal(CommandEntry::DriverWorker, 'script rehearsal', $first)->get());

        $next = new AdvanceScriptTestStepCommand($run->id);
        $this->assertFalse($journal->runAsJournal(CommandEntry::DriverWorker, 'script rehearsal', $next)->get());

        $stored = ScriptTestRun::locked()->findOrFail($run->id);
        $this->assertTrue($target->isSameAs($stored->frame->target()));
        $this->assertSame(2, $stored->frame->nextOrdinal);
        $this->assertCount(1, $stored->asResource()->results);
    }

    public function test_a_rehearsal_shows_the_branch_selected_by_event_data(): void
    {
        Queue::fake([AdvanceScriptTest::class]);
        $this->journal->owner()->installProfiles();
        $profile = ProfileKey::fromString('agent');
        $source = new ScriptSource(<<<'SCRIPT'
            ON EVENT Core.Messages.Events.MessageRead
                IF event.reader.id == "target"
                    YIELD "matched"
                ELSE
                    YIELD "missed"
                END
            END
            SCRIPT);
        $this->journal->actAs('Owner')->savedProfileDraft($profile, $source);

        $trigger = 'EVENT Core.Messages.Events.MessageRead';
        $first = new ScriptScenarioStep($trigger)->withPayloadFields([
            'messageId' => 'message', 'inboxId' => 'inbox', 'reader' => ['type' => 'agent', 'id' => 'target'],
        ]);
        $second = $first->withPayloadFields([
            'messageId' => 'message', 'inboxId' => 'inbox', 'reader' => ['type' => 'agent', 'id' => 'other'],
        ]);
        $scenario = new ScriptScenario('claude-code', [$first, $second]);
        $run = $this->journal->asOwner(
            new RunScriptTestCommand($profile, workingVersion: 1, scenario: $scenario),
        )->get();
        $journal = $this->app->make(JournalCommandDispatcher::class);
        $step = new AdvanceScriptTestStepCommand($run->id);

        $this->assertTrue($journal->runAsJournal(CommandEntry::DriverWorker, 'script rehearsal', $step)->get());
        $this->assertTrue($journal->runAsJournal(CommandEntry::DriverWorker, 'script rehearsal', $step)->get());

        $results = ScriptTestRun::locked()->findOrFail($run->id)->asResource()->results;
        $this->assertSame(['matched', 'missed'], array_column($results, 'stdout'));
    }
}
