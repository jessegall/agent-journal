<?php

declare(strict_types=1);

namespace Tests\Deprecated\States;

use App\Deprecated\Actors\ActorReference;
use App\Agents\Dtos\AgentText;
use App\Deprecated\Drivers\Hooks\Enums\ReplyType;
use App\Deprecated\Processes\Commands\RecordProcessRun\RecordProcessRunCommand;
use App\Deprecated\Processes\Enums\ShellDialect;
use App\Deprecated\Processes\Events\UnknownShellCommandAdmitted;
use App\Deprecated\Projects\Dtos\ProjectSelection;
use App\Deprecated\Shell\Enums\ShellCommandGroup;
use App\Deprecated\Shell\Events\ShellCommandClassified;
use App\Deprecated\States\ClassifyShellCommandState;
use App\Deprecated\States\StartPayloads\ClassifyStart;
use Tests\Deprecated\Support\Assertions\StateAssert;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsState;
use Tests\Deprecated\Support\Seeding\SessionHook;
use Tests\Deprecated\Support\Seeding\StateHandle;
use Tests\Deprecated\TestCase;

/**
 * The agent ran a program no rule knows and the root state held it to classify it: it is told once, may use five more
 * tools, then its writes are refused until it classifies each; the last classification ends the state, and another unknown
 * program joins the list and starts the budget again.
 */
#[TestsState(ClassifyShellCommandState::class)]
final class ClassifyShellCommandStateTest extends TestCase
{
    use CommitsHookRecords;

    protected const array TABLES = ['agent_stacks', 'shell_receipts'];

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->agent('Builder');
    }

    public function test_the_agent_is_notified_then_held_after_five_tools_until_it_classifies_the_program(): void
    {
        $notified = AgentText::of('core.processes.classify', ['programs' => 'acme-counter', 'left' => 4]);
        $this->ranUnknown('acme-counter --count 15');

        $this->journal->stateOn('Builder', $this->classifying(['acme-counter']), fn (StateHandle $classify) => $classify
            ->steps([SessionHook::toolFinished('ls')], fn (StateAssert $state) => $state->notifies($notified))
            ->steps($this->toolsFinished(4), fn (StateAssert $state) => $state->isLive())
            ->fileEdit('src/Counter.php', fn (StateAssert $state) => $state->replies(ReplyType::Deny))
            ->event($this->classified('acme-counter'), fn (StateAssert $state) => $state->isPopped()));
    }

    public function test_another_unknown_program_joins_the_list_and_starts_the_budget_again(): void
    {
        $this->ranUnknown('acme-counter --count 15');

        $this->journal->stateOn('Builder', $this->classifying(['acme-counter']), fn (StateHandle $classify) => $classify
            ->steps($this->toolsFinished(5), fn (StateAssert $state) => $state->isLive())
            ->event($this->ran(['acme-report']), fn (StateAssert $state) => $state->isLive())
            ->fileEdit('src/Counter.php', fn (StateAssert $state) => $state->replies(ReplyType::Delegate))
            ->event($this->classified('acme-counter'), fn (StateAssert $state) => $state->isLive())
            ->event($this->classified('acme-report'), fn (StateAssert $state) => $state->isFinished()));
    }

    /**
     * The agent runs the line, whose unknown program the root state then holds it to classify.
     */
    private function ranUnknown(string $line): void
    {
        $command = new RecordProcessRunCommand(
            line: $line,
            dialect: ShellDialect::Bash,
            folder: '.',
            requestKey: 'unknown-run',
            projectSelectionKey: ProjectSelection::all()->key(),
        );

        $this->journal->runAs('Builder', $command);
    }

    /**
     * @return list<SessionHook>
     */
    private function toolsFinished(int $count): array
    {
        return array_map(fn () => SessionHook::toolFinished('ls'), range(1, $count));
    }

    /**
     * @param  list<string>  $programs
     */
    private function classifying(array $programs): ClassifyShellCommandState
    {
        return new ClassifyShellCommandState(new ClassifyStart($this->journal->agentCalled('Builder')->id, $programs));
    }

    /**
     * @param  list<string>  $programs
     */
    private function ran(array $programs): UnknownShellCommandAdmitted
    {
        return new UnknownShellCommandAdmitted('run-2', $this->builder(), $programs);
    }

    private function classified(string $program): ShellCommandClassified
    {
        $projectId = $this->journal->agentCalled('Builder')->project_id ?? '';

        return new ShellCommandClassified($projectId, $program, ShellCommandGroup::Tool, $this->builder());
    }

    private function builder(): ActorReference
    {
        return ActorReference::forAgent($this->journal->agentCalled('Builder')->id);
    }
}
