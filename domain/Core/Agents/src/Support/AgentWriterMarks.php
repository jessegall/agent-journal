<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Drivers\Contracts\DriverRegistry;
use App\Http\Spotlight\Contracts\WriterMarkSource;
use Domain\Core\Agents\Models\Agent;
use Override;

/**
 * The driver's mark of the agents among some writers.
 */
final readonly class AgentWriterMarks implements WriterMarkSource
{
    public function __construct(private DriverRegistry $drivers) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function marksOf(array $actorIds): array
    {
        if ($actorIds === []) {
            return [];
        }

        return Agent::query()
            ->forActorIds($actorIds)
            ->limit(count($actorIds))
            ->get()
            ->mapWithKeys(fn (Agent $agent): array => [$agent->actor_id => $this->drivers->markOf($agent->driver)])
            ->all();
    }
}
