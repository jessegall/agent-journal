<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use App\Http\Screens\Data\ChildCardBadgeData;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\AgentsAtWork;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Dto\WorkProgress;
use Override;

/**
 * Counts the child agents of the chat that start, work or wait, and reads whether one of them waits for the user.
 *
 * @implements PageResolver<ChildCardBadgeData>
 */
final readonly class StartedAgentsBadgeResolver implements PageResolver
{
    public function __construct(
        private ChatRequest $request,
        private AgentsApi $agents,
        private AgentsAtWork $atWork,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): ChildCardBadgeData
    {
        $filters = AgentFilters::startedUnder($this->request->runSubject())->undismissed();
        $atWork = $this->agents->findMany($filters, $this->atWork);

        if ($atWork->isEmpty()) {
            // One that finished still shows, so the card stays.
            return ChildCardBadgeData::from(['isHidden' => ! $this->agents->exists($filters)]);
        }

        $needsViewer = $atWork->contains(static fn (WorkProgress $progress): bool => $progress->waitsForUser());

        return ChildCardBadgeData::from([
            'count' => $atWork->count(),
            'needsViewer' => $needsViewer,
        ]);
    }
}
