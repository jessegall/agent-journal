<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\CreateBackgroundProcess;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Contracts\DriverRegistry;
use App\Engine\Options\Option;
use App\Engine\Projects\Contracts\WorkingFolderReader;
use App\Engine\Sessions\Contracts\CurrentRun;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Models\DriverRun;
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
        private CurrentRun $currentRun,
        private ProcessQueue $queue,
        private WorkingFolderReader $folders,
    ) {}

    /**
     * Creates the process for the run the request came from, while that run is the agent's and still works, and starts
     * its program once it is saved.
     *
     * @param  CreateBackgroundProcessCommand  $command
     * @param  Actor  $actor
     * @return Generator<int, StartProcess, mixed, Process>
     */
    public function handle(CreateBackgroundProcessCommand $command, Actor $actor): Generator
    {
        $refusal = ProcessRefused::noActiveRun();
        $run = $this->currentRun->origin()->flatMap(self::activeRunOf(...))->getOrThrow($refusal);
        $launcher = $this->drivers->processLauncherFor($run->processDriver());
        $projectKey = $this->folders->projectKeyOf($actor)->getOrElse($actor->actorId());
        $readiness = new ProcessReadiness($launcher->refusalFor($run->machineRun()->actor_id), $projectKey);

        $process = Process::createInBackground($actor, $run, $readiness, $command->data);

        if ($process->startsAtOnce()) {
            yield from $this->queue->startNew($process);
        } else {
            yield from $this->queue->fill();
        }

        return $process->refresh();
    }

    /**
     * The run of the origin, while it has not ended and nobody requested it to stop.
     *
     * @param  RunOrigin  $origin
     * @return Option<DriverRun>
     */
    private static function activeRunOf(RunOrigin $origin): Option
    {
        return DriverRun::query()
            ->whereKey($origin->runId)
            ->forOrigin($origin->actorId, $origin->subject)
            ->active()
            ->option();
    }
}
