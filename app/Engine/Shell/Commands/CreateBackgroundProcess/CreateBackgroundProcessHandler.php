<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\CreateBackgroundProcess;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Sessions\CurrentRun;
use App\Engine\Sessions\DriverRunStore;
use App\Engine\Shell\Contracts\ProcessLauncher;
use App\Engine\Shell\Data\CreateBackgroundProcessData;
use App\Engine\Shell\Exceptions\ProcessRefused;
use App\Engine\Shell\Jobs\StartProcess;
use App\Engine\Shell\Models\Process;
use Generator;

#[Handles(CreateBackgroundProcessCommand::class)]
final readonly class CreateBackgroundProcessHandler extends CommandHandler
{
    public function __construct(
        private ProcessLauncher $launcher,
        private DriverRunStore $runs,
        private CurrentRun $currentRun,
    ) {}

    /**
     * Creates the process for the run the request came from, while that run is the agent's and still works, and starts
     * its program once it is saved.
     *
     * @param  Actor  $actor
     * @param  CreateBackgroundProcessData  $data
     * @return Generator<int, StartProcess, mixed, Process>
     */
    public function handle(Actor $actor, CreateBackgroundProcessData $data): Generator
    {
        $refusal = ProcessRefused::noContainer();
        $run = $this->currentRun->origin()->flatMap($this->runs->active(...))->getOrThrow($refusal);
        $isUnusable = $run->actor_id !== $actor->getKey() || ! $this->launcher->canStartFor($actor->getKey());

        if ($isUnusable) {
            throw $refusal;
        }

        $process = Process::createInBackground($actor, $run, $data);

        yield new StartProcess($process->id);

        return $process;
    }
}
