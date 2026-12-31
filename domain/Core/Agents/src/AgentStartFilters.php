<?php

declare(strict_types=1);

namespace Domain\Core\Agents;

use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use Domain\Core\Agents\Enums\AgentStartStatus;
use Domain\Core\Agents\Enums\StartCause;
use Domain\Core\Agents\Models\AgentStart;
use Override;

/**
 * Which starts of agents to read.
 *
 * @extends ResourceFilters<AgentStart>
 */
final readonly class AgentStartFilters extends ResourceFilters
{
    /**
     * The last start of each agent in the inbox, in the order they started.
     */
    public static function inInbox(string $inboxId): self
    {
        return self::all()->whereBounded(static fn (ModelQuery $query): ModelQuery => $query->inInbox($inboxId));
    }

    /**
     * The last start of the actors in each inbox they started in, in the order they started.
     */
    public static function forActors(string ...$actorIds): self
    {
        $ids = array_values($actorIds);

        return self::all()->whereBounded(static fn (ModelQuery $query): ModelQuery => $query->forActorIds($ids));
    }

    /**
     * Keeps the starts that wait for a free place to run, that of a new agent and of a turn held back alike.
     */
    public function waitsForPlace(): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->waitingForPlace());
    }

    /**
     * The first started first.
     */
    #[Override]
    protected function inDefaultOrder(): static
    {
        return $this->inOrder(static fn (ModelQuery $query): ModelQuery => $query->oldest('id'));
    }

    /**
     * Leaves out starts with the cause unless they have the given status.
     */
    public function exceptCauseUnlessStatus(StartCause $cause, AgentStartStatus $status): self
    {
        return $this->where(
            static fn (ModelQuery $query): ModelQuery => $query->exceptCauseUnlessStatus($cause, $status),
        );
    }

    /**
     * Keeps starts with the statuses and starts updated since the earliest of them, within the selection so far.
     */
    public function overlappingStatuses(AgentStartStatus ...$statuses): self
    {
        $selected = array_values($statuses);

        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->overlappingStatuses($selected));
    }
}
