<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\GiveTaskToAgent;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Some;
use Domain\Tasks\Concerns\HandsTaskOver;
use Domain\Tasks\Jobs\TellWorkerOfComments;
use Domain\Tasks\Jobs\TellWorkersOfComments;
use Domain\Tasks\Jobs\WithdrawTaskNotice;
use Domain\Tasks\Jobs\WithdrawTaskNotices;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Support\TaskAccess;
use Domain\Tasks\Support\TaskReceivers;
use Generator;

#[Handles(GiveTaskToAgentCommand::class)]
final readonly class GiveTaskToAgentHandler extends CommandHandler
{
    use HandsTaskOver;

    public function __construct(private TaskAccess $access, private TaskReceivers $receivers) {}

    /**
     * Gives the task to the child agent, which reads about the task in its brief.
     *
     * @param  GiveTaskToAgentCommand  $command
     * @param  Task  $task
     * @param  Actor  $child
     * @param  Actor  $actor
     * @return Generator<int, TellWorkerOfComments|TellWorkersOfComments|WithdrawTaskNotice|WithdrawTaskNotices, mixed, Task>
     */
    public function handle(GiveTaskToAgentCommand $command, Task $task, Actor $child, Actor $actor): Generator
    {
        $this->access->assertMayGive($actor, $task);
        $this->receivers->assertMayGet($child, $actor);

        yield from $this->handOver($task, new Some($child), new Some($actor));

        return $task;
    }
}
