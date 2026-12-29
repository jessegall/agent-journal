<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Data\StartedAgentCallData;
use Domain\Chat\Http\Requests\StartedAgentRequest;
use Domain\Chat\Support\StartedAgentHistoryReader;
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
        private StartedAgentHistoryReader $work,
    ) {}

    /**
     * {@inheritDoc}
     *
     * @return list<StartedAgentCallData>
     */
    #[Override]
    public function resolve(): array
    {
        return $this->work->openedCallOf($this->request->record()->id, $this->request->callKey());
    }
}
