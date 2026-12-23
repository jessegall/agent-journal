<?php

declare(strict_types=1);

namespace Domain\Core\Agents;

use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use Domain\Core\Agents\Enums\AgentStartStatus;
use Domain\Core\Agents\Enums\StartCause;
use Domain\Core\Agents\Models\AgentStart;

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
        return new self()
            ->whereBounded(static fn (ModelQuery $query): ModelQuery => $query->inInbox($inboxId))
            ->inOrder(static fn (ModelQuery $query): ModelQuery => $query->oldest('id'));
    }

    /**
     * Leaves out starts with the cause unless they have the given status.
     */
    public function exceptCauseUnlessStatus(StartCause $cause, AgentStartStatus $status): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->where(
            static fn (ModelQuery $group): ModelQuery => $group->whereNot('cause', $cause)->orWhere('status', $status),
        ));
    }

    /**
     * Keeps starts with the statuses and starts updated since the earliest of them, within the selection so far.
     */
    public function overlappingStatuses(AgentStartStatus ...$statuses): self
    {
        return $this->where(static function (ModelQuery $query) use ($statuses): void {
            $earliest = (clone $query)->whereIn('status', $statuses)->selectRaw('min(created_at)');

            $query->where(
                static fn (ModelQuery $group): ModelQuery => $group
                    ->whereIn('status', $statuses)
                    ->orWhere('updated_at', '>=', $earliest),
            );
        });
    }
}
