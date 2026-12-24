<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\ReturnTasks;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Some;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Tasks\Enums\TaskNews;
use Domain\Tasks\Jobs\NotifyTaskChange;
use Domain\Tasks\Jobs\TellWorkerOfComments;
use Domain\Tasks\Jobs\WithdrawTaskNotice;
use Domain\Tasks\Models\Task;
use Generator;

#[Handles(ReturnTasksCommand::class)]
final readonly class ReturnTasksHandler extends CommandHandler
{
    public function __construct(private AgentsApi $agents, private ActorResolver $actors) {}

    /**
     * Gives back each task the subagent still has; nothing when the agent above it is gone too.
     *
     * @param  ReturnTasksCommand  $command
     * @return Generator<int, NotifyTaskChange|TellWorkerOfComments|WithdrawTaskNotice>
     */
    public function handle(ReturnTasksCommand $command): Generator
    {
        if ($this->agents->findFirst(AgentFilters::forActors($command->parentActorId))->isEmpty()) {
            return;
        }

        $parent = $this->actors->actorOf($command->parentActorId);
        $tasks = Task::query()->heldBy($command->subagentId)->notEnded()->lowestNumberFirst()->lockForUpdate()->get();

        foreach ($tasks as $task) {
            $previousHolderId = $task->handTo(new Some($parent));

            yield from WithdrawTaskNotice::forHolder($task->id, $previousHolderId);
            yield new TellWorkerOfComments($task->id);

            yield new NotifyTaskChange($task->id, $parent->actorId(), $command->subagentId, TaskNews::WorkOver);
        }
    }
}
