<?php

declare(strict_types=1);

namespace Domain\TestExtension\Commands\NoteWaitingTasks;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use Domain\Tasks\Contracts\TaskContract;
use Domain\Tasks\Contracts\TasksApi;
use Domain\Tasks\Contracts\TaskWaitContract;
use Domain\Tasks\TaskFilters;
use Domain\Tasks\TaskPlacesInLine;
use Domain\Tasks\TasksDomain;
use Domain\Tasks\TaskWaitWords;
use Domain\TestExtension\Commands\CreateTestNote\CreateTestNoteCommand;
use Domain\TestExtension\Data\CreateNoteData;
use Domain\TestExtension\Data\NoteWaitingTasksData;
use Illuminate\Support\Str;

#[Handles(NoteWaitingTasksCommand::class)]
#[RequiresOptionalDomain(TasksDomain::class)]
final readonly class NoteWaitingTasksHandler extends CommandHandler
{
    private const int TASKS_LIMIT = 20;

    private const int SHOWN_CHARACTERS = 150;

    public function __construct(
        private TasksApi $tasks,
        private TaskPlacesInLine $positions,
        private TaskWaitWords $words,
        private CommandBus $commands,
    ) {}

    /**
     * Creates the note of each of the agent's tasks.
     */
    public function handle(NoteWaitingTasksData $data): void
    {
        $filters = TaskFilters::heldBy($data->agent)->limit(self::TASKS_LIMIT);

        foreach ($this->linesOf($filters) as $line) {
            $this->commands->dispatch(new CreateTestNoteCommand(CreateNoteData::new($line)));
        }
    }

    /**
     * The line of each task, cut to what a note shows.
     *
     * @param  TaskFilters  $filters
     * @return list<string>
     */
    private function linesOf(TaskFilters $filters): array
    {
        $withFilters = $filters->withWaits();
        $positions = $this->tasks->findMany($filters, $this->positions);
        $words = $this->tasks->findMany($filters, $this->words);
        $lines = [];

        foreach ($this->tasks->findMany($withFilters) as $id => $task) {
            $position = Option::fromValue($positions->get($id))->map(strval(...))->getOrElse('-');
            $why = implode(', ', $words->get($id, []));

            $lines[] = Str::limit($this->lineOf($task, $position, $why), self::SHOWN_CHARACTERS);
        }

        return $lines;
    }

    /**
     * The words of the note about the task.
     */
    private function lineOf(TaskContract $task, string $position, string $why): string
    {
        $waits = implode(', ', array_map(self::waitLineOf(...), $task->waits()));

        return __('test_extension.waiting_task', [
            'title' => $task->title,
            'place' => $position,
            'why' => $why,
            'waits' => $waits === '' ? '-' : $waits,
            'since' => $task->waitingSince->getOrElse('-'),
            'ended' => $task->endedAt->getOrElse('-'),
        ]);
    }

    /**
     * The type of the wait and what it names, with a mark when a user has to act.
     */
    private static function waitLineOf(TaskWaitContract $wait): string
    {
        $named = $wait->recordId->orElse($wait->until)->map(static fn (string $value): string => ":{$value}");
        $needsUser = $wait->needsUser ? '!' : '';

        return $wait->type.$named->getOrElse('').$needsUser;
    }
}
