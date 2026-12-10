<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Processes;

use App\Deprecated\Actors\Contracts\AgentTextRenderer;
use App\Deprecated\Processes\Commands\StartProcess\StartProcessCommand;
use App\Deprecated\Processes\Enums\RunOrigin;
use App\Deprecated\Processes\Exceptions\StartProcessRefused;
use App\Deprecated\Processes\Models\ProcessOutput;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Projects\Dtos\ProjectSelection;
use App\Deprecated\Shell\Data\ReaderDefinition;
use App\Deprecated\Shell\Enums\ShellCommandGroup;
use App\Deprecated\Shell\Models\ShellCommandClassification;
use App\Deprecated\States\AgentState;
use App\Deprecated\States\Contracts\StateBuilder;
use App\Deprecated\States\StartPayloads\OutputStart;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\Support\Seeding\StateHandle;
use Tests\Deprecated\TestCase;

/**
 * An agent starts a watched command in its own container: the run is bound to its session and container, its output
 * runs on behind the agent, who is told when it ends; no container, or a list of commands, starts nothing; a
 * pipe is dropped with a notice, and the line runs in its shell as given.
 */
#[TestsCommand(StartProcessCommand::class)]
final class StartProcessTest extends TestCase
{
    use RefreshHookDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['journal.processes.runner' => true]);
        $this->journal->owner()->agent('Builder')->holdSupervisorStarts();
    }

    public function test_the_run_is_bound_to_the_agents_session_and_its_supervisor_started_with_no_container_yet(): void
    {
        $name = 'read the composer file';
        $session = $this->journal->sessionOf('Builder');
        $session->runIn('container-1');

        $number = $this->journal->runAs(
            'Builder',
            new StartProcessCommand(line: 'cat composer.json', name: $name, group: ShellCommandGroup::Tool, projectSelectionKey: ProjectSelection::all()->key()),
        )->get()->output;
        $run = $this->journal->assertSupervisorStarted($number)->runOfOutput($number);

        $this->assertSame(
            [RunOrigin::Watched, $session->id, null, $name],
            [$run->origin, $run->initiating_session_id, $run->container_id, $run->name],
        );
    }

    public function test_an_inline_reader_is_kept_with_the_programs_classification(): void
    {
        $this->journal->sessionOf('Builder')->runIn('container-1');
        $reader = ReaderDefinition::from(
            ['rules' => [['role' => 'outcome', 'pattern' => '^ok$']], 'failure_field' => 'failed'],
        );

        $this->journal->runAs(
            'Builder',
            new StartProcessCommand(line: 'acme-counter', name: 'count', group: ShellCommandGroup::Script, folder: null, reader: $reader, projectSelectionKey: ProjectSelection::all()->key()),
        );

        $classification = ShellCommandClassification::query()->acrossProjects()->where(
            'program',
            'acme-counter',
        )->sole();
        $this->assertNotNull($classification->reader);
    }

    public function test_a_program_the_journal_does_not_know_is_classified_with_the_group_it_started_with(): void
    {
        $this->journal->sessionOf('Builder')->runIn('container-1');

        $this->journal->runAs(
            'Builder',
            new StartProcessCommand(line: 'acme-counter --count 15', name: 'count to fifteen', group: ShellCommandGroup::Script, projectSelectionKey: ProjectSelection::all()->key()),
        );

        $classification = ShellCommandClassification::query()->acrossProjects()->where(
            'program',
            'acme-counter',
        )->sole();
        $this->assertSame(ShellCommandGroup::Script, $classification->group);
    }

    public function test_the_output_runs_on_behind_the_agent_who_is_notified_when_it_ends(): void
    {
        $this->journal->sessionOf('Builder')->runIn('container-1');

        $number = $this->journal->runAs(
            'Builder',
            new StartProcessCommand(line: 'cat composer.json', name: 'read the composer file', group: ShellCommandGroup::Tool, projectSelectionKey: ProjectSelection::all()->key()),
        )->get()->output;
        $run = $this->journal->runOfOutput($number);

        $this->assertTrue(
            ProcessOutput::query()->ofRun($run->id)->first()?->hasMovedOn(),
        );
        $this->journal->stateOn('Builder', $this->outputState($run, $number), fn (StateHandle $output) => $output);
    }

    public function test_a_session_without_a_container_starts_nothing(): void
    {
        $this->expectExceptionObject(StartProcessRefused::noContainer());

        $this->journal->runAs(
            'Builder',
            new StartProcessCommand(line: 'cat composer.json', name: 'read the composer file', group: ShellCommandGroup::Tool, projectSelectionKey: ProjectSelection::all()->key()),
        );
    }

    public function test_a_list_of_commands_starts_nothing(): void
    {
        $this->journal->sessionOf('Builder')->runIn('container-1');

        $this->expectExceptionObject(StartProcessRefused::notOneCommand());

        $this->journal->runAs(
            'Builder',
            new StartProcessCommand(line: 'cat composer.json && wc -l composer.json', name: 'count composer lines', group: ShellCommandGroup::Tool, projectSelectionKey: ProjectSelection::all()->key()),
        );
    }

    public function test_a_pipe_is_dropped_and_the_agent_is_notified(): void
    {
        $this->journal->sessionOf('Builder')->runIn('container-1');

        $read = 'cat composer.json';
        $started = $this->journal->runAs(
            'Builder',
            new StartProcessCommand(line: "{$read} | wc -l", name: 'read the composer file', group: ShellCommandGroup::Tool, projectSelectionKey: ProjectSelection::all()->key()),
        )->get();
        $run = $this->journal->runOfOutput($started->output);

        $this->assertSame(['bash', '-c', $read], $run->plan->watchedCommand()->literalArguments());
        $expected = $this->app->make(AgentTextRenderer::class)->render('core.processes.pipe_dropped');
        $this->assertSame(
            $expected,
            $started->notice,
        );
    }

    public function test_a_shell_line_runs_as_given_without_being_planned(): void
    {
        $this->journal->sessionOf('Builder')->runIn('container-1');
        $line = 'bash -lc "echo $HOME | tr a-z A-Z; sleep 1"';

        $started = $this->journal->runAs(
            'Builder',
            new StartProcessCommand(line: $line, name: 'shout the home folder', group: ShellCommandGroup::Script, projectSelectionKey: ProjectSelection::all()->key()),
        )->get();
        $run = $this->journal->runOfOutput($started->output);

        $this->assertSame(['bash', '-c', $line], $run->plan->watchedCommand()->literalArguments());
        $this->assertNull($started->notice);
    }

    public function test_a_terminal_chat_starts_nothing(): void
    {
        $this->journal->idleAgent('Chat')->startSession('Chat', 'Chat', 'terminal-claude');
        $this->expectExceptionObject(StartProcessRefused::noContainer());

        $this->journal->runAs(
            'Chat',
            new StartProcessCommand(line: 'cat composer.json', name: 'read the composer file', group: ShellCommandGroup::Tool, projectSelectionKey: ProjectSelection::all()->key()),
        );
    }

    private function outputState(ProcessRun $run, int $number): AgentState
    {
        return $this->app->make(StateBuilder::class)->make(
            new OutputStart($run->id, $this->journal->agentCalled('Builder')->id, $number),
        );
    }
}
