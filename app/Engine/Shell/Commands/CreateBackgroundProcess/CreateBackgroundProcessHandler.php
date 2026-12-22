<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\CreateBackgroundProcess;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Contracts\DriverRegistry;
use App\Engine\Sessions\Contracts\CurrentRun;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Shell\Data\CreateBackgroundProcessData;
use App\Engine\Shell\Dto\ProcessReadiness;
use App\Engine\Shell\Exceptions\ProcessRefused;
use App\Engine\Shell\Jobs\StartProcess;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessQueue;
use Generator;

#[Handles(CreateBackgroundProcessCommand::class)]
final readonly class CreateBackgroundProcessHandler extends CommandHandler
{
    public function __construct(
        private DriverRegistry $drivers,
        private DriverRunStore $runs,
        private CurrentRun $currentRun,
        private ProcessQueue $queue,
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
        $refusal = ProcessRefused::noActiveRun();
        $run = $this->currentRun->origin()->flatMap($this->runs->active(...))->getOrThrow($refusal);
        $launcher = $this->drivers->processLauncherFor($run->processDriver());
        $readiness = new ProcessReadiness($launcher->refusalFor($actor->actorId()));

        $process = Process::createInBackground($actor, $run, $readiness, $data);

        yield from $this->queue->fill();

        return $process->refresh();
    }
}
