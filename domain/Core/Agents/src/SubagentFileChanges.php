<?php

declare(strict_types=1);

namespace Domain\Core\Agents;

use App\Engine\Domains\Contracts\ResultFormat;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use App\Engine\Sessions\Resources\DriverRunFileChangeResource;
use Closure;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Support\SubagentProgressReader;
use Illuminate\Support\Collection;
use Override;

/**
 * Gives the files each of the agents changed for its work as a subagent, by its id, the newest first.
 *
 * @implements ResultFormat<Collection<string, list<DriverRunFileChangeResource>>>
 */
final readonly class SubagentFileChanges implements ResultFormat
{
    public function __construct(private SubagentProgressReader $progress) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(ResourceFilters $filters, ModelQuery $query, Closure $recordOf): Collection
    {
        /**
         * @var Collection<string, Agent> $agents
         */
        $agents = $filters->recordsOf($query);

        return $agents->map(fn (Agent $agent): array => $this->progress->fileChangesOf($agent->asResource()));
    }
}
