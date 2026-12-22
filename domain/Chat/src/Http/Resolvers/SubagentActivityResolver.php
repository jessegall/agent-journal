<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Data\SubagentActivityData;
use Domain\Chat\Http\Requests\ChatSubagentRequest;
use Domain\Chat\Support\SubagentActivityReader;
use Domain\Core\Agents\Contracts\AgentsApi;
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
        return $this->activities->linesOf($this->agents->subagentActivityOf($this->request->record()->id)->toolCalls);
    }
}
