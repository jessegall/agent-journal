<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Commands;

use App\Bus\Contracts\JournalCommandDispatcher;
use App\Bus\Enums\CommandEntry;
use App\Profiles\ProfileKey;
use Domain\Scripts\Resolvers\ScriptEditorBindingResolver;
use Domain\Scripts\Resolvers\ScriptTestRunResolver;
use Domain\Scripts\Commands\AdvanceScriptTestStep\AdvanceScriptTestStepCommand;
use Domain\Profiles\Commands\RunScriptTest\RunScriptTestCommand;
use Domain\Scripts\Data\ScriptScenario;
use Domain\Scripts\Data\ScriptScenarioStep;
use Domain\Scripts\Data\ScriptSource;
use Domain\Scripts\Jobs\AdvanceScriptTest;
use Domain\Scripts\Models\ScriptTestRun;
use Domain\Chat\ChatDomain;
use Domain\Profiles\Commands\RemoveScriptEditorChat\RemoveScriptEditorChatCommand;
use Domain\Profiles\Commands\StartScriptEditorChat\StartScriptEditorChatCommand;
use Illuminate\Support\Facades\Queue;
use Tests\Support\CommitsHookRecords;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsCommand;
use Domain\Profiles\Tests\TestCase;

#[TestsCommand(AdvanceScriptTestStepCommand::class)]
final class AdvanceScriptTestStepTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = [];

    /**
     * Chat, which starts and removes a script editor.
     */
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(ChatDomain::class, \Domain\Profiles\ProfilesDomain::class);
    }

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

    public function test_a_run_its_bound_editor_started_goes_on_until_the_editor_is_removed(): void
    {
        Queue::fake([AdvanceScriptTest::class]);
        $this->journal->owner()->installProfiles()->account('Editor account')->signInAccount('Editor account');
        $profile = ProfileKey::fromString('agent');
        $bindingId = $this->journal->asOwner(new StartScriptEditorChatCommand($profile))->get()->id;
        $editor = ScriptEditorBindingResolver::one($bindingId)->resolve()->agent;
        $this->journal->actAsAgentIds($editor->id, $editor->latestSession->id);
        $steps = [new ScriptScenarioStep('stop'), new ScriptScenarioStep('stop')];
        $rehearsal = new RunScriptTestCommand($profile, workingVersion: 0, scenario: new ScriptScenario('claude-code', $steps));
        $run = $this->journal->run($rehearsal)->get();
        $journal = $this->app->make(JournalCommandDispatcher::class);

        $first = new AdvanceScriptTestStepCommand($run->id);
        $this->assertTrue($journal->runAsJournal(CommandEntry::DriverWorker, 'script rehearsal', $first)->get());

        $this->journal->asOwner(new RemoveScriptEditorChatCommand($profile, $bindingId));
        $next = new AdvanceScriptTestStepCommand($run->id);
        $this->assertFalse($journal->runAsJournal(CommandEntry::DriverWorker, 'script rehearsal', $next)->get());
        $this->assertTrue(ScriptTestRunResolver::one($run->id)->resolve()->cancelled);
    }
}
