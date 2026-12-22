<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Data\SubagentCallData;
use Domain\Chat\Http\Requests\ChatSubagentRequest;
use Domain\Chat\Support\SubagentActivityReader;
use Domain\Core\Agents\Contracts\AgentsApi;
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
        $calls = $this->agents->subagentActivityOf($this->request->record()->id)->toolCalls;

        return $this->activities->callOf($calls, $this->request->callKey());
    }
}
