<?php

declare(strict_types=1);

namespace Tests\Deprecated\States;

use App\Deprecated\Actors\ActorReference;
use App\Agents\Dtos\AgentText;
use App\Deprecated\Drivers\Hooks\Enums\ReplyType;
use App\Deprecated\Processes\Commands\RecordProcessRun\RecordProcessRunCommand;
use App\Deprecated\Processes\Enums\ShellDialect;
use App\Deprecated\Projects\Dtos\ProjectSelection;
use App\Deprecated\Shell\Commands\ClassifyShellCommand\ClassifyShellCommandCommand;
use App\Deprecated\Shell\Enums\ShellCommandGroup;
use App\Deprecated\Shell\Events\ShellCommandReaderWritten;
use App\Deprecated\States\CreateReaderState;
use App\Deprecated\States\StartPayloads\ReaderStart;
use Tests\Deprecated\Support\Assertions\StateAssert;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsState;
use Tests\Deprecated\Support\Seeding\SessionHook;
use Tests\Deprecated\Support\Seeding\StateHandle;
use Tests\Deprecated\TestCase;

/**
 * Once the agent classified a program it ran, the classify state hands it to the reader reminder: every ten tools the
 * agent is reminded that the program has no reader, it is never held for it, and writing the reader finishes it.
 */
#[TestsState(CreateReaderState::class)]
final class CreateReaderStateTest extends TestCase
{
    use CommitsHookRecords;

    protected const array TABLES = ['agent_stacks', 'shell_receipts'];

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->agent('Builder');
        $line = new RecordProcessRunCommand(
            line: 'acme-check --all',
            dialect: ShellDialect::Bash,
            folder: '.',
            requestKey: 'unknown-run',
            projectSelectionKey: ProjectSelection::all()->key(),
        );
        $this->journal->runAs('Builder', $line);
        $this->journal->runAs(
            'Builder',
            new ClassifyShellCommandCommand(program: 'acme-check', group: ShellCommandGroup::Inspection, projectSelectionKey: ProjectSelection::all()->key()),
        );
    }

    public function test_every_tenth_tool_reminds_the_agent_without_holding_it_until_the_reader_is_written(): void
    {
        $reminder = AgentText::of('core.processes.write_reader', ['programs' => 'acme-check']);

        $this->journal->stateOn('Builder', $this->reminding(), fn (StateHandle $reader) => $reader
            ->steps($this->toolsFinished(9), fn (StateAssert $state) => $state->isLive())
            ->steps([SessionHook::toolFinished('ls')], fn (StateAssert $state) => $state->notifies($reminder))
            ->fileEdit('src/Check.php', fn (StateAssert $state) => $state->stackReplies(ReplyType::Allow))
            ->steps($this->toolsFinished(10), fn (StateAssert $state) => $state->notifies($reminder))
            ->event($this->readerWritten(), fn (StateAssert $state) => $state->isFinished()));
    }

    /**
     * @return list<SessionHook>
     */
    private function toolsFinished(int $count): array
    {
        return array_map(fn () => SessionHook::toolFinished('ls'), range(1, $count));
    }

    private function reminding(): CreateReaderState
    {
        return new CreateReaderState(new ReaderStart($this->journal->agentCalled('Builder')->id, ['acme-check']));
    }

    private function readerWritten(): ShellCommandReaderWritten
    {
        $builder = $this->journal->agentCalled('Builder');
        $writer = ActorReference::forAgent($builder->id);

        return new ShellCommandReaderWritten($builder->project_id ?? '', 'acme-check', $writer);
    }
}
