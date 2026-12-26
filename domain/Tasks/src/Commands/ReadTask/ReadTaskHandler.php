<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\ReadTask;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Support\TaskOverviewReader;

#[Handles(ReadTaskCommand::class)]
final readonly class ReadTaskHandler extends CommandHandler
{
    public function __construct(private TaskOverviewReader $overviews) {}

    /**
     * Gives the task with everything written about it. Only a text that could be given counts as read.
     *
     * @param  Task  $task
     * @param  Actor  $actor
     * @return array<string, mixed>
     */
    public function handle(Task $task, Actor $actor): array
    {
        $overview = $this->overviews->overviewOf($task->id);

        $task->read($actor);

        return $overview;
    }
}
