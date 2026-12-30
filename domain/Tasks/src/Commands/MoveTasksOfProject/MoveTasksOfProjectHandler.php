<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\MoveTasksOfProject;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Some;
use Domain\Tasks\Concerns\HandsTaskOver;
use Domain\Tasks\Enums\TaskNews;
use Domain\Tasks\Jobs\NotifyTaskChange;
use Domain\Tasks\Jobs\TellWorkerOfComments;
use Domain\Tasks\Jobs\TellWorkersOfComments;
use Domain\Tasks\Jobs\WithdrawTaskNotice;
use Domain\Tasks\Jobs\WithdrawTaskNotices;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Support\TaskFollowUps;
use Domain\Tasks\Support\TaskProjectFinder;
use Generator;

#[Handles(MoveTasksOfProjectCommand::class)]
final readonly class MoveTasksOfProjectHandler extends CommandHandler
{
    use HandsTaskOver;

    public function __construct(private TaskProjectFinder $projects) {}

    /**
     * Moves each task, so no agent takes one of nobody unseen, and notifies those that worked on one.
     *
     * @param  MoveTasksOfProjectCommand  $command
     * @param  Actor  $actor
     * @return Generator<int, NotifyTaskChange|TellWorkerOfComments|TellWorkersOfComments|WithdrawTaskNotice|WithdrawTaskNotices>
     */
    public function handle(MoveTasksOfProjectCommand $command, Actor $actor): Generator
    {
        $destination = $this->projects->besides($command->destination, $command->projectId);

        $followUps = new TaskFollowUps();

        foreach (Task::query()->ofProject($command->projectId)->inPartsById() as $task) {
            $wasInHand = $task->status->isWorkedOn();

            if ($task->moveTo($destination)) {
                $followUps->withdraw(WithdrawTaskNotice::whenStarted($task));
            }

            if ($task->holder_actor_id->isEmpty() && ! $task->hasEnded()) {
                $this->handOverWith($followUps, $task, new Some($actor));
            }

            foreach ($task->holder_actor_id->filter(static fn (): bool => $wasInHand) as $holderId) {
                yield new NotifyTaskChange($task->id, $holderId, $actor->actorId(), TaskNews::Moved);
            }
        }

        yield from $followUps->jobs();
    }
}
