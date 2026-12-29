<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\SettleStartedTasks;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Some;
use Domain\Tasks\Enums\TaskNews;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Jobs\HandOutTasks;
use Domain\Tasks\Jobs\NotifyTaskChange;
use Domain\Tasks\Jobs\WithdrawTaskNotice;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Support\OnlineGiverReader;
use Generator;

#[Handles(SettleStartedTasksCommand::class)]
final readonly class SettleStartedTasksHandler extends CommandHandler
{
    public function __construct(private OnlineGiverReader $givers, private ActorResolver $actors) {}

    /**
     * Wakes the agent for the tasks it got no notice of yet, and takes back those it got one of and left.
     *
     * @param  SettleStartedTasksCommand  $command
     * @return Generator<int, HandOutTasks|NotifyTaskChange|WithdrawTaskNotice>
     */
    public function handle(SettleStartedTasksCommand $command): Generator
    {
        $tasks = Task::query()->heldBy($command->actorId)->withStatuses(TaskStatus::Started)->inPartsById();
        $wokenIds = [];

        foreach ($tasks as $task) {
            if (! $task->is_woken) {
                $wokenIds[] = $task->id;

                continue;
            }

            $keeper = new Some($this->actors->actorOf($command->actorId));

            $task->takeBack($this->givers->giverOf($task->asResource()), $keeper);

            yield from WithdrawTaskNotice::forHolder($task->id, new Some($command->actorId));
            yield HandOutTasks::of($task);
        }

        yield from NotifyTaskChange::forTasks($wokenIds, $command->actorId, $command->actorId, TaskNews::StillStarted);
    }
}
