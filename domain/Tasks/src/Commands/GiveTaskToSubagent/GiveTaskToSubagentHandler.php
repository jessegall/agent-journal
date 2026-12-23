<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\GiveTaskToSubagent;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Some;
use Domain\Tasks\Jobs\TellWorkerOfComments;
use Domain\Tasks\Jobs\WithdrawTaskNotice;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Support\TaskAccess;
use Domain\Tasks\Support\TaskReceivers;
use Generator;

#[Handles(GiveTaskToSubagentCommand::class)]
final readonly class GiveTaskToSubagentHandler extends CommandHandler
{
    public function __construct(private TaskAccess $access, private TaskReceivers $receivers) {}

    /**
     * Gives the task to the subagent, which reads about the task in its brief.
     *
     * @param  GiveTaskToSubagentCommand  $command
     * @param  Task  $task
     * @param  Actor  $subagent
     * @param  Actor  $actor
     * @return Generator<int, TellWorkerOfComments|WithdrawTaskNotice, mixed, Task>
     */
    public function handle(GiveTaskToSubagentCommand $command, Task $task, Actor $subagent, Actor $actor): Generator
    {
        $this->access->assertMayHandOver($actor, $task);
        $this->receivers->assertMayGet($subagent, $actor);

        $previousHolderId = $task->handTo(new Some($subagent), new Some($actor));

        yield from WithdrawTaskNotice::forHolder($command->taskId, $previousHolderId);
        yield new TellWorkerOfComments($command->taskId);

        return $task;
    }
}
