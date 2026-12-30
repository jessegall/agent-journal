<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\BlockTask;

use Domain\Tasks\Jobs\EndApprovedChecks;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Tasks\Data\BlockTaskData;
use Domain\Tasks\Jobs\OpenTaskAtTime;
use Domain\Tasks\Jobs\WithdrawTaskNotice;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Support\Waits\TaskWaitPlanner;
use Generator;

#[Handles(BlockTaskCommand::class)]
final readonly class BlockTaskHandler extends CommandHandler
{
    public function __construct(private TaskWaitPlanner $planner, private AgentsApi $agents) {}

    /**
     * Blocks the task and keeps what it waits for in place of what it waited for before.
     *
     * @param  BlockTaskCommand  $command
     * @param  Task  $task
     * @param  Actor  $actor
     * @param  BlockTaskData  $data
     * @return Generator<int, EndApprovedChecks|OpenTaskAtTime|WithdrawTaskNotice, mixed, Task>
     */
    public function handle(BlockTaskCommand $command, Task $task, Actor $actor, BlockTaskData $data): Generator
    {
        $task->block($actor, $data);

        $planned = $this->planner->plan($task->asResource(), $actor, $data);

        yield from EndApprovedChecks::of($task->waits, array_column($planned, 'subjectId'));

        $task->waits->each->delete();

        foreach ($planned as $wait) {
            $made = $task->waitFor($actor, $wait->type, $wait->subjectId, $wait->value);

            if ($wait->needsUser) {
                $made->noteUserNeed();
            }

            foreach ($wait->opensAt as $at) {
                yield new OpenTaskAtTime($made->subject_id, $at);
            }
        }

        if ($planned === []) {
            foreach ($this->agents->findFirst(AgentFilters::parentOf($actor->actorId())) as $parent) {
                $task->noteUnopened($actor, $parent->actorId);
            }
        }

        yield from WithdrawTaskNotice::forHolder($task->id, $task->holder_actor_id);

        return $task;
    }
}
