<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Options\Option;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Data\SubagentCallData;
use Domain\Chat\Http\Requests\ChatSubagentRequest;
use Domain\Chat\Support\SubagentActivityReader;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\SubagentToolCalls;
use Override;

/**
 * Reads what the opened line of the subagent's work stands for.
 *
 * @implements PageResolver<list<SubagentCallData>>
 */
final readonly class SubagentCallResolver implements PageResolver
{
    public function __construct(
        private ChatSubagentRequest $request,
        private AgentsApi $agents,
        private SubagentToolCalls $calls,
        private SubagentActivityReader $activities,
    ) {}

    /**
     * {@inheritDoc}
     *
     * @return list<SubagentCallData>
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
