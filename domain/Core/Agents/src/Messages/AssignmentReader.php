<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Messages;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\States\ActorState;
use App\Engine\States\Contracts\CurrentWalk;
use App\Engine\States\Contracts\KnownFrameReader;
use Carbon\CarbonInterface;
use Domain\Core\Agents\Contracts;
use Domain\Core\Agents\Contracts\AgentAssignmentContract;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\AgentAssignment;
use Domain\Core\Agents\Resources\AgentAssignmentResource;
use Domain\Core\Agents\States\WaitingState;
use Domain\Core\Agents\Support\WalkedAgentReader;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\Enums\ArchiveFilter;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\Models\Message;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Collection;
use Override;

/**
 * The work a parent gave a child agent, and whether it still stands between the two agents it was given between.
 */
#[Scoped]
final readonly class AssignmentReader implements Contracts\AssignmentReader
{
    /**
     * How many of the newest messages of an inbox are read for what an agent waits for and answers there.
     */
    private const int NEWEST_MESSAGES_LIMIT = 20;

    public function __construct(
        private InboxesApi $inboxes,
        private KnownFrameReader $frames,
        private ActorResolver $actors,
        private CurrentWalk $walk,
        private WalkedAgentReader $agents,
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
        return $this->inInbox($inboxId)
            ->filter(static fn (AgentAssignment $work): bool => in_array($work->parent_actor_id, $actorIds, true)
                && in_array($work->child_actor_id, $actorIds, true))
            ->filter(fn (AgentAssignment $found): bool => $this->isActive($found->asResource()));
    }

    /**
     * The assignment made in one inbox, including work no longer active.
     *
     * @param  string  $inboxId
     * @return Option<AgentAssignment>
     */
    public function inInbox(string $inboxId): Option
    {
        $key = 'assignment-inbox:'.$inboxId;

        return $this->walk->remember(
            $key,
            static fn (): Option => AgentAssignment::query()->forInbox($inboxId)->option(),
        );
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
        return $this->inInbox($inboxId)->filter(
            static fn (AgentAssignment $work): bool => $work->child_actor_id === $childActorId,
        )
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
     * {@inheritDoc}
     */
    #[Override]
    public function answeredAt(
        string $inboxId,
        string $childActorId,
        string $messageId,
        CarbonInterface $writtenAt,
    ): Option {
        foreach ($this->activeWorkOf($inboxId, $childActorId) as $work) {
            $parent = $this->actors->actorOf($work->parent_actor_id);

            $written = $this->newestIn($inboxId)->filter(
                static fn (MessageContract $message): bool => $message->actorId === $parent->actorId()
                    && $message->createdAt->lte($writtenAt),
            );

            $isWritten = $written->contains(static fn (MessageContract $message): bool => $message->id === $messageId);

            if ($isWritten) {
                return new Some($messageId);
            }

            return Option::fromValue($written->last())
                ->map(static fn (MessageContract $message): string => $message->id);
        }

        return new Some($messageId);
    }

    /**
     * The newest messages of the inbox, the oldest of them first.
     *
     * @param  string  $inboxId
     * @return Collection<int, MessageContract>
     */
    public function newestIn(string $inboxId): Collection
    {
        $filters = MessageFilters::inInbox($inboxId)->last(self::NEWEST_MESSAGES_LIMIT);

        return $this->walk->remember(
            "newest-messages:{$inboxId}",
            fn (): Collection => $this->inboxes->findMessages($filters)->values(),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function standingInboxesOf(array $childActorIds): array
    {
        if ($childActorIds === []) {
            return [];
        }

        $most = count($childActorIds);

        $assignments = AgentAssignment::query()->whereIn('child_actor_id', $childActorIds)
            ->limit($most)->with('message')->get();

        return $this->standingAmong($assignments, InboxFilters::all())->pluck('inbox_id', 'child_actor_id')->all();
    }

    /**
     * Whether the child agent waits for a command in the work, and has not been given its end yet.
     */
    public function isWaitingForCommand(AgentAssignmentResource $work): bool
    {
        return array_any(
            $this->frames->statesLike($this->actors->actorOf($work->childActorId), WaitingState::class),
            static fn (ActorState $state): bool => $state instanceof WaitingState
                && $state->isWaitingIn($work->inboxId),
        );
    }

    /**
     * Whether the work still stands: both original agents are there and in its inbox, and its brief was not deleted.
     */
    public function isActive(AgentAssignmentResource $assignment): bool
    {
        $key = 'standing-assignment:'.$assignment->id;

        return $this->walk->remember($key, fn (): bool => $this->stillStands($assignment));
    }

    /**
     * Whether the assignment has its original agents and brief in its inbox.
     */
    private function stillStands(AgentAssignmentResource $assignment): bool
    {
        return $this->hasOriginalAgents($assignment) && $this->inboxes->exists(
            InboxFilters::all()
                ->only($assignment->inboxId)
                ->withAnyOf([$assignment->parentActorId])
                ->withAnyOf([$assignment->childActorId])
                ->holdingMessage($assignment->messageId),
        );
    }

    /**
     * The ids of the assignments that stand in an inbox that was not archived, so their children still go on with them,
     * read for all of them at once.
     *
     * @param  Collection<int, AgentAssignment>  $assignments  with their brief
     * @return list<string>
     */
    public function openAmong(Collection $assignments): array
    {
        $filters = InboxFilters::all()->matching(ArchiveFilter::Active);

        return $this->standingAmong($assignments, $filters)->pluck('id')->values()->all();
    }

    /**
     * The assignments with their original agents present and their brief still in a selected inbox.
     *
     * @param  Collection<int, AgentAssignment>  $assignments
     * @param  InboxFilters  $inboxFilter
     * @return Collection<int, AgentAssignment>
     */
    private function standingAmong(Collection $assignments, InboxFilters $inboxFilter): Collection
    {
        if ($assignments->isEmpty()) {
            return $assignments;
        }

        $inboxIds = $assignments->pluck('inbox_id')->unique()->values()->all();
        $filters = $inboxFilter->only($inboxIds)->withMembers();
        $inboxes = $this->inboxes->findMany($filters)->keyBy('id');

        $children = Agent::query()->whereKey($assignments->pluck('child_id')->all());
        $parentIds = $children->toBase()->pluck('parent_id', 'id');

        return $assignments
            ->filter(static fn (AgentAssignment $work): bool => $work->getRelation('message') instanceof Message)
            ->filter(static fn (AgentAssignment $work): bool => $parentIds->get($work->child_id) === $work->parent_id)
            ->filter(self::standsIn(?, $inboxes));
    }

    /**
     * Whether the inbox of the work is among the selected inboxes and still has both agents.
     *
     * @param  AgentAssignment  $work
     * @param  Collection<string, InboxContract>  $inboxes  by their id
     * @return bool
     */
    private static function standsIn(AgentAssignment $work, Collection $inboxes): bool
    {
        $actorIds = [$work->parent_actor_id, $work->child_actor_id];

        return Option::fromValue($inboxes->get($work->inbox_id))
            ->filter(static fn (InboxContract $inbox): bool => array_diff($actorIds, $inbox->memberActorIds()) === [])
            ->isDefined();
    }

    /**
     * Whether the child is still there as the child agent of the same parent; an agent deleted since leaves its actor.
     */
    private function hasOriginalAgents(AgentAssignmentResource $assignment): bool
    {
        return $this->agents->agentOf($assignment->childActorId)
            ->flatMap(static fn (Agent $child): Option => $child->parent_id)
            ->select($assignment->parentId)
            ->isDefined();
    }
}
