<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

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
use App\Engine\Shell\Contracts\ProcessLauncher;
use App\Engine\Shell\Data\CreateBackgroundProcessData;
use App\Engine\Shell\Models\Process;
use Domain\Chat\Jobs\CloseRecordDockLater;
use Domain\Chat\Listeners\ShowBackgroundProcess;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Support\MarkRegistry;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Override;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

/**
 * Tests that a process an agent starts is a card in the chat it works in, which the dock may show too.
 */
#[ListenerTest(ShowBackgroundProcess::class)]
final class ShowBackgroundProcessTest extends EngineTestCase
{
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

        $launcher->shouldReceive('refusalFor')->andReturn(None::create());
        $launcher->shouldReceive('outputOf')->andReturn(None::create());
    }

    public function test_a_process_an_agent_starts_is_a_card_in_the_chat_instead_of_a_line_and_may_dock(): void
    {
        $chatId = $this->workingChat();

        $this->startProcess();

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

    public function test_a_process_of_a_native_child_is_a_line_in_the_chat_and_never_a_card(): void
    {
        $chatId = $this->dockChat();
        $run = $this->workInRun($this->current()->actor(), $chatId);
        $payload = ['session_id' => 'one', 'tool_use_id' => 'call-1', 'agent_id' => 'a63b'];
        $call = new HookCall('PreToolUse', $payload, ToolType::Other, toolName: new Some('processes_start'));

        $this->dispatch(new RecordHookCallCommand($run->id, $call, HookResponse::neutral()));

        $data = CreateBackgroundProcessData::new('Count to 30', 'sleep 30');

        $this->dispatch(new CreateBackgroundProcessCommand($data, new Some(['claudecode/toolUseId' => 'call-1'])));

        $this->assertDatabaseHas('chat_marks', ['inbox_id' => $chatId, 'mark_key' => MarkRegistry::PROCESS]);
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

        $this->finishShellCommand($run->id, 'call-2', ['stdout' => '', 'backgroundTaskId' => 'b2']);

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
        $call = new HookCall(
            'PostToolUse',
            ['tool_use_id' => $toolUseId, 'tool_response' => $answer],
            ToolType::Shell,
            toolName: new Some('Bash'),
            shellCall: new Some(new ShellCall('sleep', new Some(is_string($answer) ? $answer : ''))),
        );

        $recorded = $call->withHookId((string) Str::ulid());

        $this->dispatch(new RecordHookCallCommand($runId, $recorded, HookResponse::neutral()));
    }

    /**
     * Starts a named process as an agent does with processes_start.
     */
    private function startProcess(): void
    {
        $this->dispatch(new CreateBackgroundProcessCommand(CreateBackgroundProcessData::new('Count to 30', 'sleep 30')));
    }
}
