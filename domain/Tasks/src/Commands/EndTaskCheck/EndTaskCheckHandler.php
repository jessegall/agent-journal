<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\EndTaskCheck;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Tasks\Data\CreateTaskLogData;
use Domain\Tasks\Jobs\EndApprovedChecks;
use Domain\Tasks\Models\Task;
use Generator;

#[Handles(EndTaskCheckCommand::class)]
final readonly class EndTaskCheckHandler extends CommandHandler
{
    public function __construct(private ActorResolver $actors) {}

    /**
     * Takes the wait away and stops its check; one that is gone by now is left out.
     *
     * @param  EndTaskCheckCommand  $command
     * @param  Task  $task
     * @return Generator<int, EndApprovedChecks>
     */
    public function handle(EndTaskCheckCommand $command, Task $task): Generator
    {
        $waits = $task->waits()->whereKey($command->waitId)->get();

        foreach ($waits as $wait) {
            yield from EndApprovedChecks::of($waits);

            $actor = $this->actors->actorOf($wait->actor_id);

            $wait->delete();

            $task->noteWaitsChanged();

            $task->addLog($actor, CreateTaskLogData::new(text: $command->reason));
        }
    }
}
