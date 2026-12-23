<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Options\Option;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\AgentAssignment;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\Enums\ArchiveFilter;
use Domain\Core\Inboxes\InboxFilters;

/**
 * Where an agent works for its owner: the active inbox it shares with the actor it belongs to.
 */
final readonly class OwnerInboxReader
{
    public function __construct(private InboxesApi $inboxes, private ActorResolver $actors) {}

    /**
     * The active inbox the agent shares with its owner; none for an agent without an owner or such an inbox.
     *
     * @param  string  $agentActorId
     * @return Option<string>
     */
    public function inboxOf(string $agentActorId): Option
    {
        $agent = $this->actors->actorOf($agentActorId);

        return self::ownerIdOf($agentActorId)
            ->map($this->actors->actorOf(...))
            ->map(static fn (Actor $owner): InboxFilters => InboxFilters::forActor($agent)->alsoWith($owner))
            ->flatMap(fn (InboxFilters $filters): Option => Option::fromValue(
                $this->inboxes->findMany($filters->matching(ArchiveFilter::Active)->limit(1))->first(),
            ))
            ->map(static fn (InboxContract $inbox): string => $inbox->id);
    }

    /**
     * Whether the agent's owner is a member of the inbox.
     */
    public function isOwnerIn(string $inboxId, string $agentActorId): bool
    {
        $filters = InboxFilters::all()->withMembers()->only($inboxId);
        $inbox = $this->inboxes->findMany($filters)->get($inboxId);

        $memberIds = Option::fromValue($inbox)
            ->map(static fn (InboxContract $record): array => $record->memberActorIds())
            ->getOrElse([]);

        return self::ownerIdOf($agentActorId)->filter(in_array(?, $memberIds, true))->isDefined();
    }

    /**
     * The owner of the inbox; none for an inbox that has none.
     *
     * @param  string  $inboxId
     * @return Option<Actor>
     */
    public function inboxOwnerOf(string $inboxId): Option
    {
        return $this->inboxes->findById($inboxId)
            ->flatMap(static fn (InboxContract $inbox): Option => $inbox->ownerActorId)
            ->map($this->actors->actorOf(...));
    }

    /**
     * The inbox where work waits for the agent: the one it shares with its owner, or else that of its newest
     * assignment.
     *
     * @param  Actor  $agent
     * @return Option<string>
     */
    public function inboxAwaiting(Actor $agent): Option
    {
        $inbox = $this->inboxOf($agent->actorId());

        if ($inbox->isDefined()) {
            return $inbox;
        }

        return AgentAssignment::query()
            ->forChildActor($agent->actorId())
            ->latest('id')
            ->option()
            ->map(static fn (AgentAssignment $work): string => $work->inbox_id);
    }

    /**
     * Whether the message is an agent's answer to the reader, and requests no answer itself.
     */
    public function isAnswerOfAgent(MessageContract $message, Actor $reader): bool
    {
        if ($message->requestsAnswer) {
            return false;
        }

        $answersReader = $message->quotedMessage()
            ->filter(static fn (MessageContract $quoted): bool => $quoted->actorId === $reader->actorId())
            ->isDefined();

        return $answersReader && Agent::query()->forActorId($message->actorId)->exists();
    }

    /**
     * The actor id of the agent's owner; none for an agent without one.
     *
     * @param  string  $agentActorId
     * @return Option<string>
     */
    private static function ownerIdOf(string $agentActorId): Option
    {
        return Agent::query()->forActorId($agentActorId)->option()
            ->flatMap(static fn (Agent $agent): Option => Option::fromValue($agent->owner_actor_id));
    }
}
