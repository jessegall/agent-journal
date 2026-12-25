<?php

declare(strict_types=1);

namespace Domain\Core\Agents;

use App\Engine\Domains\Contracts\ResultFormat;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use Closure;
use Domain\Core\Agents\Dto\SubagentProgress;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Support\SubagentProgressReader;
use Illuminate\Support\Collection;
use Override;

/**
 * Gives how far each of the agents is that starts, works or waits as a subagent, by its id. Those whose work is over for
 * sure are left out first, as reading how far one is takes a few queries.
 *
 * @implements ResultFormat<Collection<string, SubagentProgress>>
 */
final readonly class SubagentsAtWork implements ResultFormat
{
    public function __construct(private SubagentProgressReader $progress) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(ResourceFilters $filters, ModelQuery $query, Closure $recordOf): Collection
    {
        /**
         * @var ResourceFilters<Agent> $filters
         * @var ModelQuery<Agent> $query
         */
        $filters->assertBounded();

        return new Collection($this->progress->atWorkAmong($filters->applyTo($query)));
    }
}
