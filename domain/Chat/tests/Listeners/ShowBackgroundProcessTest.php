<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Drivers\Claude\HookProtocol;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Drivers\ShellCall;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\CurrentRun;
use App\Engine\Shell\Commands\CreateBackgroundProcess\CreateBackgroundProcessCommand;
use App\Engine\Shell\Commands\CreateJournalProcess\CreateJournalProcessCommand;
use App\Engine\Shell\Contracts\ProcessLauncher;
use App\Engine\Shell\Data\CreateBackgroundProcessData;
use App\Engine\Shell\Data\CreateJournalProcessData;
use App\Engine\Shell\Models\Process;
use Domain\Chat\Jobs\CloseRecordDockLater;
use Domain\Chat\Listeners\ShowBackgroundProcess;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

/**
 * Tests that a process an agent starts is a card in the chat it works in, which the dock may show too.
 */
#[TestSubject(ShowBackgroundProcess::class)]
final class ShowBackgroundProcessTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use RecordsNativeChildren;
    use SeedsDockItems;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        // The queue of a test runs a job at once, so the card would close before its five seconds.
        Queue::fake([CloseRecordDockLater::class]);

        $launcher = $this->mock(ProcessLauncher::class)->shouldIgnoreMissing();

        $launcher->shouldReceive('refusalFor', 'outputOf', 'usedMemoryOf')->andReturn(None::create());
    }

    public function test_a_process_an_agent_starts_is_a_card_in_the_chat_instead_of_a_line_and_may_dock(): void
    {
        $chatId = $this->workingChat();

        $queries = $this->queriesOn('inboxes', $this->startProcess(...));
        $reads = array_filter($queries, static fn (string $sql): bool => str_starts_with($sql, 'select * from "inboxes"'));

        // The mark and the queued dock command each bind the chat once.
        $this->assertCount(2, $reads, implode("\n", $queries));

        $process = Process::query()->firstOrFail();
        $marks = ChatMark::query()->inInbox($chatId);

        $this->assertSame(1, $marks->clone()->forRecord(RecordReference::of($process))->count());
        $this->assertSame(1, $marks->count());
        $this->assertSame(1, DockItem::query()->openIn($chatId)->count());
    }

    public function test_a_process_started_from_an_older_chat_docks_only_there(): void
    {
        $olderChatId = $this->dockChat();
        $newerChatId = $this->dockChat();
        $actor = $this->current()->actor();
        $olderRun = $this->workInRun($actor, $olderChatId);

        $this->workInRun($actor, $newerChatId);

        $this->app->make(CurrentRun::class)->enter($olderRun->asResource());

        $this->startProcess();

        $this->assertSame(1, DockItem::query()->openIn($olderChatId)->count());
        $this->assertSame(0, DockItem::query()->openIn($newerChatId)->count());
    }

    public function test_work_of_the_journal_is_a_card_only_in_the_chat_it_was_set_off_from(): void
    {
        $chatId = $this->workingChat();
        $actorId = $this->current()->actor()->actorId();

        foreach ([
            'elsewhere' => new None(),
            'here' => new Some(InboxSubject::of($chatId)),
        ] as $name => $subject) {
            $work = RecordReference::to(Process::class, $name);
            $data = CreateJournalProcessData::new($work, $actorId, $name, $name, $subject);

            $this->dispatch(new CreateJournalProcessCommand($data));
        }

        $shown = Process::query()->where('command', 'here')->sole();
        $marks = ChatMark::query()->inInbox($chatId);

        $this->assertSame(1, $marks->clone()->forRecord(RecordReference::of($shown))->count());
        $this->assertSame(1, $marks->count());
    }

    public function test_a_process_of_a_native_child_shows_where_it_works_and_not_in_the_chat_of_the_user(): void
    {
        [$chatId] = $this->workAsChildInUserChat();

        $this->startProcess();

        $record = RecordReference::of(Process::query()->sole());

        $this->assertSame(0, ChatMark::query()->inInbox($chatId)->forRecord($record)->count());
        $this->assertSame(1, ChatMark::query()->forRecord($record)->count());
        $this->assertSame(0, DockItem::query()->openIn($chatId)->count());
    }

    public function test_a_shell_command_docks_only_once_its_driver_moved_it_to_the_background(): void
    {
        $chatId = $this->dockChat();
        $run = $this->workInRun($this->current()->actor(), $chatId);

        $this->requestShellCommand($run->id, 'call-1');
        $this->finishShellCommand($run->id, 'call-1', 'done');
        $this->requestShellCommand($run->id, 'call-2');

        $this->assertSame(0, DockItem::query()->openIn($chatId)->count());

        $this->finishShellCommand($run->id, 'call-2', [
            'stdout' => '',
            'backgroundTaskId' => 'b2',
        ]);

        $this->assertSame(1, DockItem::query()->openIn($chatId)->count());
    }

    /**
     * Records the run asking for a shell command under the driver's tool id.
     */
    private function requestShellCommand(string $runId, string $toolUseId): void
    {
        $call = new HookCall(
            'PreToolUse',
            ['tool_use_id' => $toolUseId],
            ToolType::Shell,
            toolName: new Some('Bash'),
            shellCall: new Some(ShellCall::requested($toolUseId, 'sleep')),
        );

        $recorded = $call->withHookId((string) Str::ulid());

        $this->dispatch(new RecordHookCallCommand($runId, $recorded, HookResponse::neutral()));
    }

    /**
     * Records the shell tool of the run finishing with the answer, as text or as a driver's structured answer.
     *
     * @param  string|array<string, string>  $answer
     */
    private function finishShellCommand(string $runId, string $toolUseId, string|array $answer): void
    {
        $call = new HookProtocol()->callOf([
            'hook_event_name' => 'PostToolUse',
            'tool_use_id' => $toolUseId,
            'tool_name' => 'Bash',
            'tool_input' => ['command' => 'sleep'],
            'tool_response' => $answer,
        ]);

        $recorded = $call->withHookId((string) Str::ulid());

        $this->dispatch(new RecordHookCallCommand($runId, $recorded, HookResponse::neutral()));
    }

    /**
     * Starts a named process as an agent does with processes_start.
     */
    private function startProcess(): void
    {
        $this->dispatch(
            new CreateBackgroundProcessCommand(CreateBackgroundProcessData::new('Count to 30', 'sleep 30')),
        );
    }
}
