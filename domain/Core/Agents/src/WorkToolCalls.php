<?php

declare(strict_types=1);

namespace Domain\Core\Agents;

use App\Engine\Domains\Contracts\ResultFormat;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Dto\DriverRunToolCall;
use Closure;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Support\WorkProgressReader;
use Illuminate\Support\Collection;
use Override;

/**
 * Gives the newest tools each of the agents used for its work as a child agent, by its id, the newest first.
 *
 * @implements ResultFormat<Collection<string, list<DriverRunToolCall>>>
 */
final readonly class WorkToolCalls implements ResultFormat
{
    /**
     * @param  WorkProgressReader  $progress
     * @param  Option<string>  $requestId  the one request whose tool is read; none for the newest of all
     * @param  int  $limit  the most tools of one agent
     */
    public function __construct(
        private WorkProgressReader $progress,
        private Option $requestId = new None(),
        private int $limit = DriverRunStore::TOOL_CALLS_LIMIT,
    ) {}

    /**
     * Only the newest tool of each agent, or this many of them.
     */
    public function newest(int $count = 1): self
    {
        return clone ($this, ['limit' => $count]);
    }

    /**
     * Only the tool of the request, however long ago it was used; no tool for a request of another agent.
     */
    public function ofRequest(string $requestId): self
    {
        return clone ($this, ['requestId' => new Some($requestId)]);
    }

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

        return $agents->map($this->callsOf(...));
    }

    /**
     * The tools the agent used, or only that of the request.
     *
     * @param  Agent  $agent
     * @return list<DriverRunToolCall>
     */
    private function callsOf(Agent $agent): array
    {
        $record = $agent->asResource();

        foreach ($this->requestId as $requestId) {
            return [...$this->progress->toolCallOf($record, $requestId)];
        }

        return $this->progress->toolCallsOf($record, $this->limit);
    }
}
