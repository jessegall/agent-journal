<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\GiveTaskToSubagent;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Some;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Support\TaskAccess;
use Domain\Tasks\Support\TaskReceivers;

#[Handles(GiveTaskToSubagentCommand::class)]
final readonly class GiveTaskToSubagentHandler extends CommandHandler
{
    public function __construct(private TaskAccess $access, private TaskReceivers $receivers) {}

    /**
     * Gives the task to the subagent, without telling it again.
     */
    public function handle(Task $task, Actor $subagent, Actor $actor): Task
    {
        $this->access->assertMayHandOver($actor, $task);
        $this->receivers->assertMayGet($subagent, $actor);

        $task->handTo(new Some($subagent), new Some($actor));

        return $task;
    }
}
