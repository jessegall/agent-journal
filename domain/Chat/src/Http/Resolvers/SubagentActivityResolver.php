<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Data\SubagentActivityData;
use Domain\Chat\Http\Requests\ChatSubagentRequest;
use Domain\Chat\Support\SubagentActivityReader;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\SubagentToolCalls;
use Override;

/**
 * Reads what the subagent open in the panel beside a chat did, the newest first.
 *
 * @implements PageResolver<list<SubagentActivityData>>
 */
final readonly class SubagentActivityResolver implements PageResolver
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
     * @return list<SubagentActivityData>
     */
    #[Override]
    public function resolve(): array
    {
        $filters = AgentFilters::all()->only($this->request->record()->id);

        return $this->activities->linesOf($this->agents->findMany($filters, $this->calls)->sole());
    }
}
