<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\ReturnTasks;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Some;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Tasks\Concerns\HandsTaskOver;
use Domain\Tasks\Enums\TaskNews;
use Domain\Tasks\Jobs\HandOutTasks;
use Domain\Tasks\Jobs\NotifyTaskChange;
use Domain\Tasks\Jobs\TellWorkerOfComments;
use Domain\Tasks\Jobs\WithdrawTaskNotice;
use Domain\Tasks\Models\Task;
use Generator;

#[Handles(ReturnTasksCommand::class)]
final readonly class ReturnTasksHandler extends CommandHandler
{
    use HandsTaskOver;

    public function __construct(private AgentsApi $agents, private ActorResolver $actors) {}

    /**
     * Gives back each task the child agent still has, as one piece of news; none when the agent above it is gone.
     *
     * @param  ReturnTasksCommand  $command
     * @return Generator<int, HandOutTasks|NotifyTaskChange|TellWorkerOfComments|WithdrawTaskNotice>
     */
    public function handle(ReturnTasksCommand $command): Generator
    {
        if (! $this->agents->exists(AgentFilters::forActors($command->parentActorId))) {
            return;
        }

        $parent = $this->actors->actorOf($command->parentActorId);
        $taskIds = [];

        foreach (Task::query()->heldBy($command->childId)->notEnded()->inPartsById() as $task) {
            $taskIds[] = $task->id;

            yield from $this->handOver($task, new Some($parent));
        }

        yield new HandOutTasks();

        yield from NotifyTaskChange::forTasks($taskIds, $parent->actorId(), $command->childId, TaskNews::WorkOver);
    }
}
