<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Http\Screens\Data\ChildCardBadgeData;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Contracts\AgentsAtWork;
use Domain\Core\Agents\Dto\WorkProgress;

/**
 * Reads what the button of the child agents of a chat shows: how many work, and whether one needs the user.
 */
final readonly class StartedAgentsBadgeReader
{
    public function __construct(private AgentsApi $agents, private AgentsAtWork $atWork) {}

    /**
     * The badge for the child agents started under the subject.
     */
    public function badgeOf(string $subject): ChildCardBadgeData
    {
        $filters = AgentFilters::startedUnder($subject)->undismissed();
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
