<?php

declare(strict_types=1);

namespace Domain\Core\Agents;

use App\Engine\Domains\Contracts\ResultFormat;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use Closure;
use Domain\Core\Agents\Dto\WorkProgress;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Support\WorkProgressReader;
use Illuminate\Database\Eloquent;
use Illuminate\Support\Collection;
use Override;
use Illuminate\Container\Attributes\Scoped;

/**
 * Gives how far each of the agents is with the work it was given as a child agent, by its id; one that is no child
 * agent is left out.
 *
 * @implements ResultFormat<Collection<string, WorkProgress>>
 */
#[Scoped]
final readonly class WorkProgresses implements ResultFormat
{
    public function __construct(private WorkProgressReader $progress) {}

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

        return new Collection($this->progress->progressOf(new Eloquent\Collection($agents->values()->all())));
    }
}
