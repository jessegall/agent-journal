<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\StartNextTask;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Agents\Dto\GoalOffer;
use Domain\Tasks\Concerns\HandsTaskOver;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Jobs\TellWorkerOfComments;
use Domain\Tasks\Jobs\TellWorkersOfComments;
use Domain\Tasks\Jobs\WithdrawTaskNotice;
use Domain\Tasks\Jobs\WithdrawTaskNotices;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Support\NextTaskReader;
use Generator;

#[Handles(StartNextTaskCommand::class)]
final readonly class StartNextTaskHandler extends CommandHandler
{
    use HandsTaskOver;

    public function __construct(private NextTaskReader $tasks, private ActorResolver $actors) {}

    /**
     * Starts the task the agent can start next, taking it first when nobody has it, and gives it back; none when nothing is left for the agent where it works.
     *
     * @param  StartNextTaskCommand  $command
     * @return Generator<int, TellWorkerOfComments|TellWorkersOfComments|WithdrawTaskNotice|WithdrawTaskNotices, mixed, Option<Task>>
     */
    public function handle(StartNextTaskCommand $command): Generator
    {
        $next = $this->tasks->startableBy($command->actorId)
            ->filter(self::isOffered(?, $command->offer));

        foreach ($next as $task) {
            // Two agents that take the same task cannot both commit: the second is done again and finds it taken.
            if ($task->holder_actor_id->isEmpty()) {
                yield from $this->handOver($task, $this->actors->actorOf($command->actorId));
            }

            $task->updateWith(UpdateTaskData::fromTaskStatus(TaskStatus::Started));

            yield from WithdrawTaskNotice::whenStarted($task);
        }

        return $next;
    }

    /**
     * Whether the task is the offered one with the holder it was offered with; any task is when nothing was offered.
     *
     * @param  Task  $task
     * @param  Option<GoalOffer>  $offer
     * @return bool
     */
    private static function isOffered(Task $task, Option $offer = new None()): bool
    {
        foreach ($offer as $offered) {
            return $task->id === $offered->record->id && $task->holder_revision === $offered->holderRevision;
        }

        return true;
    }
}
