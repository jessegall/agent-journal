<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Shell\Contracts\ProcessReader;
use App\Engine\Shell\Resources\ProcessResource;
use Domain\Core\Agents\Data\StoppedAlongData;
use Domain\Core\Agents\Models\Agent;
use Illuminate\Database\Eloquent\Collection;

/**
 * Notes for agents with which agent they stopped, and which of their processes ran then.
 */
final readonly class StoppedAlongMarker
{
    public function __construct(private ProcessReader $processes) {}

    /**
     * Each one goes on with the agent that started it when that one stopped here too, and else with the stopper; one that
     * stopped with another before keeps that note.
     *
     * @param  string  $stopperActorId
     * @param  Collection<int, Agent>  $agents
     */
    public function mark(string $stopperActorId, Collection $agents): void
    {
        $unmarked = $agents->filter(static fn (Agent $agent): bool => $agent->stopped_with_actor_id->isEmpty());

        if ($unmarked->isEmpty()) {
            return;
        }

        $actorIdsByAgent = $unmarked->pluck('actor_id', 'id')->all();

        $running = collect($this->processes->runningInBackgroundOfAny($unmarked->pluck('actor_id')->values()->all()))
            ->groupBy(static fn (ProcessResource $process): string => $process->actorId);

        foreach ($unmarked as $agent) {
            $processes = $running->get($agent->actor_id, collect())->mapWithKeys(
                static fn (ProcessResource $process): array => [
                    $process->id => $process->name->getOrElse($process->command),
                ],
            );

            $above = $agent->parent_id->map(static fn (string $id): string => $actorIdsByAgent[$id] ?? $stopperActorId);

            $data = StoppedAlongData::from([
                'stopperActorId' => $above->getOrElse($stopperActorId),
                'processes' => $processes->all(),
            ]);

            $agent->stopWith($data);
        }
    }
}
