<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Engine\Drivers\ShellCall;
use App\Engine\Options\None;
use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Commands\UpdateProcess\UpdateProcessCommand;
use App\Engine\Shell\Contracts\ProcessLauncher;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Shell\Data\UpdateProcessData;
use App\Engine\Shell\Enums\ProcessType;
use App\Enums\Icon;
use Domain\Chat\Enums\ProcessOutcome;
use Domain\Chat\Listeners\MarkProcessOfChat;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Support\ToolMarkReader;
use Domain\Chat\Tests\Support\OpensMarks;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MarkProcessOfChat::class)]
final class MarkProcessOfChatTest extends EngineTestCase
{
    use OpensMarks;
    use SeedsDockItems;

    public function test_a_command_of_a_chat_run_is_marked_in_that_chat_with_its_command(): void
    {
        $chatId = $this->dockChat();
        $run = $this->workInRun($this->current()->actor(), $chatId);

        $this->runShellCommand($run->id, ShellCall::requested('call-1', 'make test'));

        $this->assertDatabaseHas('chat_marks', [
            'inbox_id' => $chatId,
            'mark_key' => ToolMarkReader::PROCESS,
            'preview' => 'make',
        ]);
    }

    public function test_a_command_of_a_command_the_chat_does_not_know_is_marked_without_a_name(): void
    {
        $chatId = $this->dockChat();
        $run = $this->workInRun($this->current()->actor(), $chatId);

        $this->runShellCommand($run->id, ShellCall::requested('call-1', 'frobnicate --all'));

        $this->assertDatabaseHas('chat_marks', [
            'inbox_id' => $chatId,
            'mark_key' => ToolMarkReader::PROCESS,
            'preview' => null,
        ]);
    }

    public function test_a_command_of_a_run_whose_chat_is_gone_is_not_marked(): void
    {
        $run = $this->workInRun($this->actor(), (string) Str::ulid());

        $this->runShellCommand($run->id, ShellCall::requested('call-1', 'make'));

        $this->assertDatabaseMissing('chat_marks', ['mark_key' => ToolMarkReader::PROCESS]);
    }

    public function test_a_command_docks_nothing_by_itself_and_its_dialog_docks_it_in_its_chat(): void
    {
        $this->mock(ProcessLauncher::class)->shouldReceive('outputOf', 'usedMemoryOf')->andReturn(None::create());

        $chatId = $this->workingChat();

        $this->commandIn($chatId, 'call-1');

        $mark = $this->processMarkIn($chatId);

        $this->assertSame(0, DockItem::query()->openIn($chatId)->count());

        $this->post($this->dialogOf($mark)->action->get()->href->get())->assertRedirect();

        $this->assertSame(1, DockItem::query()->openIn($chatId)->count());
        $this->assertTrue($this->dialogOf($mark)->action->isEmpty());
    }

    public function test_a_command_of_a_chat_run_is_marked_with_its_command_and_opens_running_with_its_command(): void
    {
        $this->mock(ProcessLauncher::class)->shouldReceive('outputOf', 'usedMemoryOf')->andReturn(None::create());

        $chatId = $this->workingChat();

        $this->commandIn($chatId, 'call-1');

        $mark = $this->processMarkIn($chatId);
        $dialog = $this->dialogOf($mark);

        $this->assertSame('make', $mark->preview->get());
        $this->assertSame('make', $dialog->content->get()->command);
        $this->assertTrue($dialog->isRunning);
        $this->assertSame(ProcessOutcome::Running->label(), $dialog->status->get());
    }

    public function test_the_line_of_a_command_shows_its_icon_and_its_dialog_the_icon_of_its_type_as_it_stands(): void
    {
        $this->mock(ProcessLauncher::class)->shouldReceive('outputOf', 'usedMemoryOf')->andReturn(None::create());

        $chatId = $this->workingChat();
        $processId = $this->commandIn($chatId, 'call-1');

        $this->assertSame(Icon::Terminal, $this->processMarkIn($chatId)->shownIcon());

        $this->dispatch(new UpdateProcessCommand($processId, UpdateProcessData::new(ProcessType::Test)));

        $this->assertSame(Icon::Flask, $this->dialogOf($this->processMarkIn($chatId))->content->get()->icon);
    }

    public function test_a_finished_command_settles_on_its_outcome_by_its_exit_code(): void
    {
        $this->mock(ProcessLauncher::class)->shouldReceive('outputOf', 'usedMemoryOf')->andReturn(None::create());

        $outcomes = [
            ProcessOutcome::Finished->label() => FinishProcessData::new(output: 'done'),
            ProcessOutcome::Success->label() => FinishProcessData::new(0, 'done'),
            ProcessOutcome::Failed->label() => FinishProcessData::new(127, 'missing'),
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

        return $marks->firstOrFail(
            static fn (ChatMark $mark): bool => $mark->mark_key->getOrElse('') === ToolMarkReader::PROCESS,
        );
    }
}
