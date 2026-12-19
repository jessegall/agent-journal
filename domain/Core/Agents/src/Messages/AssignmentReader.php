<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Messages;

use App\Engine\Options\Option;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\AgentAssignment;
use Domain\Core\Agents\Resources\AgentAssignmentResource;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\MessageFilters;

/**
 * The work a parent gave a subagent, and whether it still stands between the two agents it was given between.
 */
final readonly class AssignmentReader
{
    public function __construct(private InboxesApi $inboxes) {}

    /**
     * The work in the inbox between the actors, while it still stands; none for another inbox or pair.
     *
     * @param  string  $inboxId
     * @param  string  $parentActorId
     * @param  string  $childActorId
     * @return Option<AgentAssignment>
     */
    public function activeBetween(string $inboxId, string $parentActorId, string $childActorId): Option
    {
        return AgentAssignment::query()
            ->forInbox($inboxId)
            ->forParentActor($parentActorId)
            ->forChildActor($childActorId)
            ->option()
            ->filter(fn (AgentAssignment $found): bool => $this->isActive($found->asResource()));
    }

    /**
     * Whether the work still stands: both original agents are there and in its inbox, and its brief was not deleted.
     */
    public function isActive(AgentAssignmentResource $assignment): bool
    {
        $brief = $this->inboxes->messageHeaders(MessageFilters::acrossInboxes()->only($assignment->messageId));

        if (! self::hasOriginalAgents($assignment) || $brief->isEmpty()) {
            return false;
        }

        $agentIds = [$assignment->parentActorId, $assignment->childActorId];

        return $this->inboxes->find($assignment->inboxId, InboxFilters::all()->withMembers())
            ->filter(static fn (InboxContract $inbox): bool => array_diff($agentIds, $inbox->memberActorIds()) === [])
            ->isDefined();
    }

    /**
     * Whether the child is still there as the subagent of the same parent; an agent deleted since leaves its actor, which
     * another agent may have taken.
     */
    private static function hasOriginalAgents(AgentAssignmentResource $assignment): bool
    {
        return Agent::query()->whereKey($assignment->childId)->option()
            ->flatMap(static fn (Agent $child): Option => $child->parent_id)
            ->select($assignment->parentId)
            ->isDefined();
    }
}
