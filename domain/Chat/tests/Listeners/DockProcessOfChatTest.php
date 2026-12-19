<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Drivers\ShellCall;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\Sessions\CurrentRun;
use App\Engine\Shell\Commands\CreateBackgroundProcess\CreateBackgroundProcessCommand;
use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Contracts\ProcessLauncher;
use App\Engine\Shell\Data\CreateBackgroundProcessData;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Testing\Attributes\ListenerTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Data\MarkDialogData;
use Domain\Chat\Enums\ProcessOutcome;
use Domain\Chat\Jobs\DockRecordWhenReady;
use Domain\Chat\Listeners\DockProcessOfChat;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Support\MarkRegistry;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;

#[ListenerTest(DockProcessOfChat::class)]
final class DockProcessOfChatTest extends EngineTestCase
{
    use SeedsDockItems;

    public function test_a_command_of_a_run_in_a_chat_is_offered_to_that_chats_dock(): void
    {
        Queue::fake();

        $chatId = $this->workingChat();

        $this->commandIn($chatId, 'call-1');

        Queue::assertPushed(DockRecordWhenReady::class, 1);
    }

    public function test_a_command_of_a_run_whose_chat_is_gone_is_not_offered(): void
    {
        Queue::fake();

        $run = $this->workInRun($this->actor(), (string) Str::ulid());

        $this->runShellCommand($run->id, ShellCall::requested('call-1', 'make'));

        Queue::assertNotPushed(DockRecordWhenReady::class);
    }

    public function test_a_process_an_agent_started_from_its_older_chat_docks_only_there(): void
    {
        $launcher = $this->mock(ProcessLauncher::class)->shouldIgnoreMissing();

        $launcher->shouldReceive('refusalFor')->andReturn(None::create());
        $launcher->shouldReceive('outputOf')->andReturn(None::create());

        $olderChatId = $this->dockChat();
        $newerChatId = $this->dockChat();
        $actor = $this->current()->actor();
        $olderRun = $this->workInRun($actor, $olderChatId);

        $this->workInRun($actor, $newerChatId);

        $this->app->make(CurrentRun::class)->enter($olderRun);

        $data = CreateBackgroundProcessData::from([
            'name' => 'Count to 30',
            'command' => 'sleep 30',
        ]);

        $this->dispatch(new CreateBackgroundProcessCommand($data));

        $this->assertSame(1, DockItem::query()->openIn($olderChatId)->count());
        $this->assertSame(0, DockItem::query()->openIn($newerChatId)->count());
    }

    public function test_a_command_requested_after_its_run_was_stopped_is_not_offered(): void
    {
        Queue::fake();

        $chatId = $this->dockChat();
        $run = $this->workInRun($this->current()->actor(), $chatId);

        $this->dispatch(new StopDriverRunCommand($run->id));

        $shell = ShellCall::requested('call-1', 'make');
        $call = new HookCall('PreToolUse', [], ToolType::Shell, toolName: new Some('Bash'), shellCall: new Some($shell), toolSummary: None::create());

        $this->dispatch(new RecordHookCallCommand($run->id, $call, HookResponse::neutral()));

        $this->assertDatabaseCount('processes', 0);
        Queue::assertNotPushed(DockRecordWhenReady::class);
    }

    public function test_a_named_process_an_agent_started_in_a_chat_docks_its_card_there(): void
    {
        $launcher = $this->mock(ProcessLauncher::class)->shouldIgnoreMissing();

        $launcher->shouldReceive('refusalFor')->andReturn(None::create());
        $launcher->shouldReceive('outputOf')->andReturn(None::create());

        $chatId = $this->workingChat();

        $data = CreateBackgroundProcessData::from([
            'name' => 'Count to 30',
            'command' => 'sleep 30',
        ]);

        $this->dispatch(new CreateBackgroundProcessCommand($data));

        $this->assertSame(1, DockItem::query()->openIn($chatId)->count());
    }

    public function test_a_command_of_a_chat_run_is_marked_with_its_program_and_opens_running_with_its_command(): void
    {
        $this->mock(ProcessLauncher::class)->shouldReceive('outputOf')->andReturn(None::create());

        $chatId = $this->workingChat();

        $this->commandIn($chatId, 'call-1');

        $mark = $this->processMarkIn($chatId);
        $dialog = $this->dialogOf($mark);

        $this->assertSame('make', $mark->preview->get());
        $this->assertSame('make', $dialog->content->get()->command);
        $this->assertTrue($dialog->isRunning);
        $this->assertSame(ProcessOutcome::Running->label(), $dialog->status->get());
    }

    public function test_a_finished_command_settles_on_its_outcome_by_its_exit_code(): void
    {
        $this->mock(ProcessLauncher::class)->shouldReceive('outputOf')->andReturn(None::create());

        $outcomes = [
            ProcessOutcome::Finished->label() => FinishProcessData::from(['output' => 'done']),
            ProcessOutcome::Success->label() => FinishProcessData::from([
                'output' => 'done',
                'exitCode' => 0,
            ]),
            ProcessOutcome::Failed->label() => FinishProcessData::from([
                'output' => 'missing',
                'exitCode' => 127,
            ]),
        ];

        foreach ($outcomes as $label => $data) {
            $chatId = $this->workingChat();
            $processId = $this->commandIn($chatId, "call-{$label}");

            $this->dispatch(new FinishProcessCommand($processId, $data));

            $dialog = $this->dialogOf($this->processMarkIn($chatId));

            $this->assertFalse($dialog->isRunning);
            $this->assertSame($label, $dialog->status->get());
            $this->assertSame($data->output->get(), $dialog->content->get()->output->get());
        }
    }

    /**
     * The line of the command in the chat.
     */
    private function processMarkIn(string $chatId): ChatMark
    {
        $marks = ChatMark::query()->inInbox($chatId)->firstUpTo(20)->get();

        return $marks->firstOrFail(static fn (ChatMark $mark): bool => $mark->mark_key->getOrElse('') === MarkRegistry::PROCESS);
    }

    /**
     * What the mark opens.
     */
    private function dialogOf(ChatMark $mark): MarkDialogData
    {
        return $this->app->make(MarkRegistry::class)->read($mark);
    }
}
