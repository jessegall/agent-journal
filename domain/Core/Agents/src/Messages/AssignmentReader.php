<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Messages;

use App\Engine\Options\Option;
use Domain\Core\Agents\Models\AgentAssignment;
use Domain\Core\Inboxes\InboxesApi;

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
            ->filter($this->isActive(...));
    }

    /**
     * Whether the work still stands: both original agents are there and in its inbox, and its brief was not deleted.
     */
    public function isActive(AgentAssignment $assignment): bool
    {
        if (! $assignment->hasOriginalAgents() || $this->inboxes->findMessage($assignment->message_id)->isEmpty()) {
            return false;
        }

        $memberIds = $this->inboxes->memberIdsOf($assignment->inbox_id);

        return array_diff([$assignment->parent_actor_id, $assignment->child_actor_id], $memberIds) === [];
    }
}
