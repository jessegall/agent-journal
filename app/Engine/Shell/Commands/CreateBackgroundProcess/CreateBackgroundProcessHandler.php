<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\CreateBackgroundProcess;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Drivers\Contracts\DriverRegistry;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Projects\Contracts\WorkingFolderReader;
use App\Engine\Sessions\Contracts\CurrentRun;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Contracts\ProcessRefusalSource;
use App\Engine\Shell\Data\CreateBackgroundProcessData;
use App\Engine\Shell\Dto\ChosenPlace;
use App\Engine\Shell\Dto\PlaceRequest;
use App\Engine\Shell\Dto\ProcessReadiness;
use App\Engine\Shell\Exceptions\ProcessRefused;
use App\Engine\Shell\Jobs\StartProcess;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessPlaceResolver;
use App\Engine\Shell\ProcessQueue;
use Generator;

#[Handles(CreateBackgroundProcessCommand::class)]
final readonly class CreateBackgroundProcessHandler extends CommandHandler
{
    /**
     * The words for a machine that leave the process beside its agent.
     */
    private const array BESIDE = ['here', 'any'];

    public function __construct(
        private DriverRegistry $drivers,
        private CurrentRun $currentRun,
        private ProcessQueue $queue,
        private WorkingFolderReader $folders,
        private Journal $journal,
        private ProcessPlaceResolver $places,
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

        $projectKey = $this->folders->projectKeyOf($actor)->getOrElse($actor->actorId());
        $place = $this->placeOf($run, $command->data);
        $refusal = $this->refusalOf($run)->orElse($place->isEmpty() ? $this->launcherRefusalFor($run) : new None());
        $readiness = new ProcessReadiness($refusal, $projectKey, $place);

        $process = Process::createInBackground($actor, $run, $readiness, $command->data);

        if ($process->startsAtOnce()) {
            yield from $this->queue->startNew($process);
        } else {
            yield from $this->queue->fill();
        }

        return $process->refresh();
    }

    /**
     * Where the process goes; none beside its agent. A machine that was named is never turned into another place.
     *
     * @param  DriverRun  $run
     * @param  CreateBackgroundProcessData  $data
     * @return Option<ChosenPlace>
     *
     * @throws ProcessRefused when the named machine cannot take it
     */
    private function placeOf(DriverRun $run, CreateBackgroundProcessData $data): Option
    {
        foreach ($data->machine as $machine) {
            if (in_array($machine, self::BESIDE, true)) {
                return new None();
            }

            if ($data->type->startsAtOnce()) {
                throw ProcessRefused::staysBeside();
            }

            $source = $this->places->first()->getOrThrow(ProcessRefused::noPlace());
            $place = $source->placeFor(new PlaceRequest($run, $machine, $data->type, $data->command));

            return new Some(new ChosenPlace($source->key(), $place->line, $place->machineId));
        }

        return new None();
    }

    /**
     * Why the launcher of the run cannot start a process beside the agent now; none when it can.
     *
     * @return Option<string>
     */
    private function launcherRefusalFor(DriverRun $run): Option
    {
        return $this->drivers->processLauncherFor($run->processDriver())->refusalFor($run->machineRun()->actor_id);
    }

    /**
     * Why a domain or extension lets the run start no background process; none when none objects.
     *
     * @param  DriverRun  $run
     * @return Option<string>
     */
    private function refusalOf(DriverRun $run): Option
    {
        foreach ($this->journal->extensions()->implementing(ProcessRefusalSource::class)->make() as $source) {
            $refusal = $source->refusalFor($run);

            if ($refusal->isDefined()) {
                return $refusal;
            }
        }

        return new None();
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
