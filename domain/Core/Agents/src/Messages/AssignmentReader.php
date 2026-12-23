<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Messages;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Options\Option;
use App\Engine\States\ActorState;
use App\Engine\States\Contracts\KnownFrameReader;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\AgentAssignment;
use Domain\Core\Agents\Resources\AgentAssignmentResource;
use Domain\Core\Agents\States\WaitingState;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\MessageFilters;

/**
 * The work a parent gave a subagent, and whether it still stands between the two agents it was given between.
 */
final readonly class AssignmentReader
{
    public function __construct(
        private InboxesApi $inboxes,
        private KnownFrameReader $frames,
        private ActorResolver $actors,
    ) {}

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
     * The work the subagent does in the inbox, while it still stands; none for anyone else there.
     *
     * @param  string  $inboxId
     * @param  string  $childActorId
     * @return Option<AgentAssignment>
     */
    public function activeWorkOf(string $inboxId, string $childActorId): Option
    {
        return AgentAssignment::query()->forInbox($inboxId)->forChildActor($childActorId)->option()
            ->filter(fn (AgentAssignment $work): bool => $this->isActive($work->asResource()));
    }

    /**
     * Whether the subagent said it waits for a command in the work, and has not been given its end yet.
     */
    public function isWaitingForCommand(AgentAssignment $work): bool
    {
        return array_any(
            $this->frames->statesOf($this->actors->actorOf($work->child_actor_id)),
            static fn (ActorState $state): bool => $state instanceof WaitingState
                && $state->isWaitingIn($work->inbox_id),
        );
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

        $filters = InboxFilters::all()->withMembers()->only($assignment->inboxId);
        $inbox = $this->inboxes->findMany($filters)->get($assignment->inboxId);

        $memberIds = Option::fromValue($inbox)
            ->map(static fn (InboxContract $record): array => $record->memberActorIds())
            ->getOrElse([]);

        return array_diff($agentIds, $memberIds) === [];
    }

    /**
     * Whether the work stands and its inbox was not archived, so the child still goes on with it.
     */
    public function isOpen(AgentAssignmentResource $assignment): bool
    {
        $isArchived = $this->inboxes->findById($assignment->inboxId)
            ->filter(static fn (InboxContract $inbox): bool => $inbox->isArchived)
            ->isDefined();

        return ! $isArchived && $this->isActive($assignment);
    }

    /**
     * Whether the child is still there as the subagent of the same parent; an agent deleted since leaves its actor.
     */
    private static function hasOriginalAgents(AgentAssignmentResource $assignment): bool
    {
        return Agent::findById($assignment->childId)
            ->flatMap(static fn (Agent $child): Option => $child->parent_id)
            ->select($assignment->parentId)
            ->isDefined();
    }
}
