<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Support;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Drivers\ShellCall;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Models\Process;
use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Commands\CreateDockItem\CreateDockItemCommand;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Data\CreateDockItemData;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Resources\DockItemResource;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Memory\Commands\CreateMemory\CreateMemoryCommand;
use Domain\Memory\Data\CreateMemoryData;
use Domain\Questions\Commands\CreateQuestion\CreateQuestionCommand;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Questions\Models\Question;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Models\Task;

trait SeedsDockItems
{
    /**
     * A chat of the signed-in actor, by its id.
     */
    private function dockChat(): string
    {
        return $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$this->actor()])->id;
    }

    /**
     * A chat the signed-in actor works in, as an agent's run does, by its id.
     */
    private function workingChat(): string
    {
        $chatId = $this->dockChat();

        $this->workInRun($this->current()->actor(), $chatId);

        return $chatId;
    }

    /**
     * A new memory, by the text of its reference with its number.
     */
    private function memoryRecord(): string
    {
        $memory = $this->dispatch(new CreateMemoryCommand(CreateMemoryData::new(text: 'Run the tests.', weight: 5)));

        return "memory:{$memory->id}";
    }

    /**
     * A new task, by the text of its reference.
     */
    private function taskRecord(): string
    {
        $task = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Fix', brief: 'It drops.')));

        return RecordReference::to(Task::class, $task->id)->toText();
    }

    /**
     * A card of a new task docked in the chat by hand.
     */
    private function dockTask(string $inboxId): DockItemResource
    {
        $data = CreateDockItemData::new($this->taskRecord());

        return $this->dispatch(new CreateDockItemCommand($inboxId, $data));
    }

    /**
     * A card of a new question, which waits for its answer, docked by hand in the chat the actor works in.
     */
    private function dockQuestion(string $inboxId): DockItemResource
    {
        $question = $this->dispatch(
            new CreateQuestionCommand(
                CreateQuestionData::new(title: 'Which database?', context: 'Postgres or SQLite.'),
            ),
        );

        $record = RecordReference::to(Question::class, $question->id)->toText();

        return $this->dispatch(new CreateDockItemCommand($inboxId, CreateDockItemData::new($record)));
    }

    /**
     * The docked card as it is stored now.
     */
    private function storedDockItem(string $dockItemId): DockItem
    {
        return DockItem::query()->findOrFail($dockItemId);
    }

    /**
     * A command an agent runs in the chat, with the mark of its tool call there, by its id.
     */
    private function commandIn(string $chatId, string $toolCallId): string
    {
        $run = $this->openRunIn($chatId);
        $call = ShellCall::requested($toolCallId, 'make');
        $process = $this->runShellCommand($run->id, $call);

        $data = CreateChatMarkData::new(ChatMarkType::Using, 'Bash');

        $this->dispatch(
            new CreateChatMarkCommand($chatId, $data, new Some($run->id), new Some($process->tool_call_id)),
        );

        return $process->id;
    }

    /**
     * The run the signed-in actor works with in the chat, made when it has none open there: another one would end it.
     */
    private function openRunIn(string $chatId): DriverRun
    {
        $actor = $this->current()->actor();
        $open = DriverRun::query()->forOrigin($actor->actorId(), InboxSubject::of($chatId))->notEnded()->first();

        return $open ?? $this->workInRun($actor, $chatId);
    }

    /**
     * Records the run's driver asking to run the shell command, as a hook call the states let through, and gives the
     * process it started.
     */
    protected function runShellCommand(string $runId, ShellCall $call): Process
    {
        $hookCall = new HookCall(
            'PreToolUse',
            [],
            ToolType::Shell,
            toolName: new Some('Bash'),
            shellCall: new Some($call),
        );

        $request = $this->dispatch(new RecordHookCallCommand($runId, $hookCall, HookResponse::neutral()));

        return Process::query()->withToolCall($runId, $request->id)->firstOrFail();
    }
}
