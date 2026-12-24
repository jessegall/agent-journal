<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use App\Http\Screens\Data\ChildCardBadgeData;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Dto\SubagentProgress;
use Override;

/**
 * Counts the subagents of the chat that start, work or wait, and reads whether one of them waits for the user.
 *
 * @implements PageResolver<ChildCardBadgeData>
 */
final readonly class SubagentsBadgeResolver implements PageResolver
{
    public function __construct(private ChatRequest $request, private AgentsApi $agents) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): ChildCardBadgeData
    {
        $atWork = $this->agents->subagentsAtWorkUnder($this->request->runSubject());

        if ($atWork === []) {
            return ChildCardBadgeData::from(['isHidden' => ! $this->hasSubagents()]);
        }

        $needsViewer = array_any($atWork, static fn (SubagentProgress $progress): bool => $progress->waitsForUser());

        return ChildCardBadgeData::from([
            'count' => count($atWork),
            'needsViewer' => $needsViewer,
        ]);
    }

    /**
     * Whether the chat has a subagent to show, such as one that finished.
     */
    private function hasSubagents(): bool
    {
        $filters = AgentFilters::startedUnder($this->request->runSubject())->undismissed();

        return $this->agents->findFirst($filters)->isDefined();
    }
}
