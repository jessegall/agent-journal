<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\StopStartedAgents;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Sessions\Enums\StoppedWork;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Support\StoppedAlongMarker;
use Generator;

#[Handles(StopStartedAgentsCommand::class)]
final readonly class StopStartedAgentsHandler extends CommandHandler
{
    public function __construct(private DriverRunStore $runs, private StoppedAlongMarker $marker) {}

    /**
     * Stops each turn an agent below works on. The work is paused, as it goes on with the one above.
     *
     * @param  StopStartedAgentsCommand  $command
     * @return Generator<int, StopDriverRunCommand, mixed, void>
     */
    public function handle(StopStartedAgentsCommand $command): Generator
    {
        $below = Agent::query()->below($command->actorId)->undismissed()->get();

        if ($below->isEmpty()) {
            return;
        }

        $actorIds = $below->pluck('actor_id')->values()->all();

        $atWork = $this->runs->findMany(DriverRunFilters::byActors($actorIds)->open())
            ->filter(static fn (DriverRunContract $run): bool => $run->isInTurn && ! $run->waitsForMessage());

        $workingIds = $atWork->map(static fn (DriverRunContract $run): string => $run->actorId)->values()->all();

        // The notes come first, so the stop of each run is known to come from above.
        $this->marker->mark($command->actorId, $below->whereIn('actor_id', $workingIds)->values());

        foreach ($atWork as $run) {
            yield new StopDriverRunCommand($run->id, StoppedWork::Paused);
        }
    }
}
