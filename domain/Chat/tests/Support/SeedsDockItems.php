<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Support;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Drivers\ShellCall;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Shell\Models\Process;
use App\Engine\Testing\Attributes\WritesRecords;
use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Commands\CreateDockItem\CreateDockItemCommand;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Data\CreateDockItemData;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Resources\DockItemResource;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Memory\Data\CreateMemoryData;
use Domain\Memory\MemoryApi;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Questions\Models\Question;
use Domain\Questions\QuestionsApi;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Models\Task;
use Domain\Tasks\TasksApi;
use Illuminate\Support\Facades\DB;
use PhpOption\None;
use PhpOption\Some;

trait SeedsDockItems
{
    /**
     * A chat of the signed-in actor, by its id.
     */
    private function dockChat(): string
    {
        return $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Talk']), [$this->actor()])->id;
    }

    /**
     * A chat the signed-in actor works in, as an agent's run does, by its id.
     */
    private function workingChat(): string
    {
        $chatId = $this->dockChat();

        $this->workInRun($this->current()->actor(), InboxSubject::of($chatId));

        return $chatId;
    }

    /**
     * A new memory, by the text of its reference with its number.
     */
    private function memoryRecord(): string
    {
        $memory = $this->domain(MemoryApi::class)->create(CreateMemoryData::from([
            'text' => 'Run the tests.',
            'weight' => 5,
        ]));

        return "memory:{$memory->number}";
    }

    /**
     * A new task, by the text of its reference.
     */
    private function taskRecord(): string
    {
        $data = CreateTaskData::from(['title' => 'Fix', 'brief' => 'It drops.']);
        $task = $this->domain(TasksApi::class)->create($data);

        return RecordReference::to(Task::class, $task->id)->toText();
    }

    /**
     * A card of a new task docked in the chat by hand.
     */
    private function dockTask(string $inboxId): DockItemResource
    {
        $data = CreateDockItemData::from(['record' => $this->taskRecord()]);

        return $this->dispatch(new CreateDockItemCommand($inboxId, $data));
    }

    /**
     * A card of a new question, which waits for its answer, docked by hand in the chat the actor works in.
     */
    private function dockQuestion(string $inboxId): DockItemResource
    {
        $question = $this->domain(QuestionsApi::class)->create(CreateQuestionData::from([
            'title' => 'Which database?',
            'context' => 'Postgres or SQLite.',
        ]));

        $record = RecordReference::to(Question::class, $question->id)->toText();

        return $this->dispatch(new CreateDockItemCommand($inboxId, CreateDockItemData::from(['record' => $record])));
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
        $actor = $this->current()->actor();
        $run = $this->workInRun($actor, InboxSubject::of($chatId));
        $call = ShellCall::requested($toolCallId, 'make');
        $process = $this->runShellCommand($run->id, $call);
        $data = CreateChatMarkData::from(['type' => ChatMarkType::Using, 'subject' => 'Bash']);

        $this->dispatch(new CreateChatMarkCommand($chatId, $data, new Some($toolCallId)));

        return $process->id;
    }

    /**
     * Records the run's program asking to run the shell command, as a hook call the states let through, and gives the
     * process it started.
     */
    protected function runShellCommand(string $runId, ShellCall $call): Process
    {
        $hookCall = new HookCall('PreToolUse', 'Bash', new Some($call), [], ToolType::Shell, None::create());

        $request = $this->dispatch(new RecordHookCallCommand($runId, $hookCall, HookResponse::neutral()));

        return Process::query()->withToolCall($runId, $request->id)->firstOrFail();
    }

    /**
     * Gives the process the name of a server, as a background process has.
     */
    #[WritesRecords('a process named like a server, which a recorded hook call never names')]
    protected function nameProcessServer(string $processId): void
    {
        DB::table('processes')->where('id', $processId)->update(['name' => 'server']);
    }
}
