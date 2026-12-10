<?php

declare(strict_types=1);

namespace Domain\Sequences\Tests\Commands;

use App\Deprecated\States\Contracts\StateBuilder;
use Domain\Scripts\Commands\SaveScriptTemplate\SaveScriptTemplateCommand;
use Domain\Scripts\Data\ScriptSource;
use Domain\Sequences\Commands\DefineSequence\DefineSequenceCommand;
use Domain\Sequences\Commands\StartSequenceRun\StartSequenceRunCommand;
use Domain\Sequences\Data\SequenceStepData;
use Domain\Sequences\Resolvers\SequenceRunResolver;
use Domain\Sequences\Support\States\StartPayloads\SequenceRunStart;
use Domain\Sequences\Tests\TestCase;
use Tests\Deprecated\Support\Assertions\StateAssert;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\Seeding\StateHandle;
use Tests\Deprecated\Support\TestProjectFactory;

#[TestsCommand(StartSequenceRunCommand::class)]
final class StartSequenceRunTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = ['sequences', 'sequence_runs', 'script_templates', 'agent_stacks', 'shell_receipts'];

    public function test_a_failed_condition_skips_its_step_and_the_next_step_runs_its_action(): void
    {
        $this->journal->owner()->agent('Writer');
        $inbox = $this->journal->inboxCalled('Writer');
        $condition = $this->journal->run(new SaveScriptTemplateCommand(name: 'Skip the first step', description: '', source: ScriptSource::from([
            'text' => "ON EVENT Sequences.Events.SequenceStepReached\nREQUIRE event.step != 1\nEND",
        ])))->get();
        $source = ScriptSource::from([
            'text' => <<<SCRIPT
                ON EVENT Sequences.Events.SequenceStepReached
                    DISPATCH Core.Messages.Commands.SendMessage.SendMessageCommand(inboxId: "{$inbox->id}", body: "The scripted step ran.")
                END
                SCRIPT,
        ]);
        $action = $this->journal->run(new SaveScriptTemplateCommand(name: 'Post a message', description: '', source: $source))->get();
        $sequence = $this->journal->run(new DefineSequenceCommand('Release', [
            SequenceStepData::from([
                'id' => 'skip',
                'title' => 'Skip me',
                'runsWhen' => 'The check passes',
                'doneWhen' => 'Done',
                'conditionScript' => $condition->id,
            ]),
            SequenceStepData::from([
                'id' => 'post',
                'title' => 'Post report',
                'runsWhen' => 'Always',
                'doneWhen' => 'Report posted',
                'actionScript' => $action->id,
            ]),
        ], TestProjectFactory::localOwner()->key()))->get()->id;

        $id = $this->journal->runAs(
            'Writer',
            new StartSequenceRunCommand($sequence, $this->journal->sessionOf('Writer')->id),
        )->get();
        $this->journal->actAs('Writer');
        $run = SequenceRunResolver::one($id)->resolve();

        $this->assertSame(2, $run->current_step);
        $this->journal->stateOn(
            'Writer',
            $this->app->make(StateBuilder::class)->make(new SequenceRunStart($run)),
            fn (StateHandle $following) => $following->steps([], fn (StateAssert $state) => $state->isOnTop()),
        );
        $this->journal->assertMessageSent($inbox, 'Writer', 'The scripted step ran.');
    }
}
