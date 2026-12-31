<?php

declare(strict_types=1);

namespace Domain\Core\Agents;

use App\Engine\Domains\Contracts\ResultFormat;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use Closure;
use Domain\Core\Agents\Dto\StoppedAgent;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Support\StoppedAgentReader;
use Illuminate\Database\Eloquent;
use Illuminate\Support\Collection;
use Override;

/**
 * Gives those of the agents that stopped and wait for whoever started them, by their ids, the oldest first.
 *
 * @implements ResultFormat<Collection<string, StoppedAgent>>
 */
final readonly class StoppedAgents implements ResultFormat
{
    public function __construct(private StoppedAgentReader $stopped) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(ResourceFilters $filters, ModelQuery $query, Closure $recordOf): Collection
    {
        /**
         * @var Eloquent\Collection<int, Agent> $agents
         */
        $agents = new Eloquent\Collection($filters->recordsOf($query)->values()->all());

        return new Collection($this->stopped->among($agents))->keyBy('agentId');
    }
}
