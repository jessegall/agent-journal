<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Data\StartedAgentActivityData;
use Domain\Chat\Http\Requests\StartedAgentRequest;
use Domain\Chat\Support\StartedAgentActivityReader;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\WorkToolCalls;
use Override;

/**
 * Reads what the child agent open in the panel beside a chat did, the newest first.
 *
 * @implements PageResolver<list<StartedAgentActivityData>>
 */
final readonly class StartedAgentActivityResolver implements PageResolver
{
    public function __construct(
        private StartedAgentRequest $request,
        private AgentsApi $agents,
        private WorkToolCalls $calls,
        private StartedAgentActivityReader $activities,
    ) {}

    /**
     * {@inheritDoc}
     *
     * @return list<StartedAgentActivityData>
     */
    #[Override]
    public function resolve(): array
    {
        $filters = AgentFilters::all()->only($this->request->record()->id);

        return $this->activities->linesOf($this->agents->findMany($filters, $this->calls)->sole());
    }
}
