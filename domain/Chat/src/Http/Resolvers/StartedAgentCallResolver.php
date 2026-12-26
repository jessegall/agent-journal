<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Options\Option;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Data\StartedAgentCallData;
use Domain\Chat\Http\Requests\StartedAgentRequest;
use Domain\Chat\Support\StartedAgentActivityReader;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\WorkToolCalls;
use Override;

/**
 * Reads what the opened line of the child agent's work stands for.
 *
 * @implements PageResolver<list<StartedAgentCallData>>
 */
final readonly class StartedAgentCallResolver implements PageResolver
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
     * @return list<StartedAgentCallData>
     */
    #[Override]
    public function resolve(): array
    {
        $filters = AgentFilters::all()->only($this->request->record()->id);
        $ofRequest = $this->calls->ofRequest($this->request->callKey());
        $calls = $this->agents->findMany($filters, $ofRequest)->sole();
        $opened = Option::fromArraysValue($calls, 0);

        return $this->activities->openedCallsOf($opened);
    }
}
