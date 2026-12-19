<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Messages;

use App\Engine\Options\Option;
use Domain\Core\Agents\Models\AgentAssignment;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\Inboxes;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\MessageFilters;

/**
 * The work a parent gave a subagent, and whether it still stands between the two agents it was given between.
 */
final readonly class AssignmentReader
{
    public function __construct(private Inboxes $inboxes) {}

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
            ->filter($this->isActive(...));
    }

    /**
     * Whether the work still stands: both original agents are there and in its inbox, and its brief was not deleted.
     */
    public function isActive(AgentAssignment $assignment): bool
    {
        $brief = $this->inboxes->messageHeaders(MessageFilters::acrossInboxes()->only($assignment->message_id));

        if (! $assignment->hasOriginalAgents() || $brief->isEmpty()) {
            return false;
        }

        $agentIds = [$assignment->parent_actor_id, $assignment->child_actor_id];

        return $this->inboxes->find($assignment->inbox_id, InboxFilters::all()->withMembers())
            ->filter(static fn (InboxContract $inbox): bool => array_diff($agentIds, $inbox->memberActorIds()) === [])
            ->isDefined();
    }
}
