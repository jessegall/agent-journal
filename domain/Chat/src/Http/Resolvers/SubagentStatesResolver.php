<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Domains\Paginated;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Data\SubagentStateData;
use Domain\Chat\Entries\SubagentStateReader;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Illuminate\Support\Collection;
use Override;

/**
 * Reads how the subagents are doing that the agent of the chat started last.
 */
final readonly class SubagentStatesResolver implements PageResolver
{
    /**
     * The most subagents that are read.
     */
    private const int SUBAGENTS_LIMIT = 40;

    public function __construct(
        private ChatRequest $request,
        private AgentsApi $agents,
        private SubagentStateReader $states,
    ) {}

    /**
     * {@inheritDoc}
     *
     * @return list<SubagentStateData>
     */
    #[Override]
    public function resolve(): array
    {
        $filters = AgentFilters::startedIn($this->request->runSubject());
        $started = $this->agents->findMany($filters, new Paginated(self::SUBAGENTS_LIMIT));

        return array_values($this->states->statesOf(new Collection($started->items())));
    }
}
