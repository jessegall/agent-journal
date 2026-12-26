<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Messages;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Options\Option;
use App\Engine\States\ActorState;
use App\Engine\States\Contracts\KnownFrameReader;
use Domain\Core\Agents\Contracts;
use Domain\Core\Agents\Contracts\AgentAssignmentContract;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\AgentAssignment;
use Domain\Core\Agents\Resources\AgentAssignmentResource;
use Domain\Core\Agents\States\WaitingState;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\MessageFilters;
use Override;

/**
 * The work a parent gave a child agent, and whether it still stands between the two agents it was given between.
 */
final readonly class AssignmentReader implements Contracts\AssignmentReader
{
    public function __construct(
        private InboxesApi $inboxes,
        private KnownFrameReader $frames,
        private ActorResolver $actors,
    ) {}

    /**
     * The work in the inbox between the actors, whichever of them gave it, while it still stands; none for another inbox
     * or pair.
     *
     * @param  string  $inboxId
     * @param  list<string>  $actorIds  the two actors
     * @return Option<AgentAssignment>
     */
    public function activeBetween(string $inboxId, array $actorIds): Option
    {
        return AgentAssignment::query()
            ->forInbox($inboxId)
            ->betweenActors($actorIds)
            ->option()
            ->filter(fn (AgentAssignment $found): bool => $this->isActive($found->asResource()));
    }

    /**
     * The work the child agent does in the inbox, while it still stands; none for anyone else there.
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
     * {@inheritDoc}
     */
    #[Override]
    public function standingWorkOf(string $inboxId, string $childActorId): Option
    {
        return $this->activeWorkOf($inboxId, $childActorId)
            ->map(static fn (AgentAssignment $work): AgentAssignmentContract => $work->asResource());
    }

    /**
     * Whether the child agent said it waits for a command in the work, and has not been given its end yet.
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
        $brief = MessageFilters::all()->only($assignment->messageId);

        if (! self::hasOriginalAgents($assignment) || ! $this->inboxes->messageExists($brief)) {
            return false;
        }

        return $this->inboxes->exists(
            InboxFilters::all()
                ->only($assignment->inboxId)
                ->withAnyOf([$assignment->parentActorId])
                ->withAnyOf([$assignment->childActorId]),
        );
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
     * Whether the child is still there as the child agent of the same parent; an agent deleted since leaves its actor.
     */
    private static function hasOriginalAgents(AgentAssignmentResource $assignment): bool
    {
        return Agent::findById($assignment->childId)
            ->flatMap(static fn (Agent $child): Option => $child->parent_id)
            ->select($assignment->parentId)
            ->isDefined();
    }
}
