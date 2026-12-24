<?php

declare(strict_types=1);

namespace Domain\Plans\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Records\Events\RecordTransferred;
use App\Engine\Records\RecordReference;
use Domain\Plans\Models\Plan;
use Domain\Tasks\Commands\AssignTask\AssignTaskCommand;
use Domain\Tasks\Contracts\TasksApi;
use Domain\Tasks\Data\AssignTaskData;
use Domain\Tasks\TaskFilters;

/**
 * Hands the tasks of a plan that are not done yet to who gets the plan; one that somebody else has stays with them.
 */
final readonly class HandTasksOfPlanOver
{
    public function __construct(private CommandBus $commands, private TasksApi $tasks) {}

    /**
     * Assigns each of those tasks to the receiver.
     */
    public function handle(RecordTransferred $event): void
    {
        $record = RecordReference::fromText($event->record);

        foreach (Plan::query()->whereKey($record->id)->get() as $plan) {
            foreach ($this->tasks->findMany(TaskFilters::all()->only($plan->taskIds())->notEnded()) as $task) {
                if ($task->holderActorId->getOrElse('') === $event->giverId) {
                    $data = AssignTaskData::new($event->receiverId);

                    $this->commands->dispatch(new AssignTaskCommand($task->id, $data));
                }
            }
        }
    }
}
