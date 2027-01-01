<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Messages;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorOriginReader;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\Contracts\UserReader;
use App\Engine\Actors\Dto\ActorOrigin;
use App\Engine\Actors\JournalActor;
use App\Engine\Domains\ChronologicalPosition;
use App\Engine\Domains\Ids;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Closure;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\AgentAssignment;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\MessageHeaders;
use Generator;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Collection;

/**
 * Which messages start an agent's reply, including responses to an answer the agent requested. Someone of another journal
 * starts one as a person or an agent here does, until too many of their messages came in an hour.
 */
#[Scoped]
final class ReplyTriggerResolver
{
    /**
     * How many waiting messages one page reads.
     */
    private const int PAGE_SIZE = 50;

    /**
     * Whether each actor looked up in this request is a user, by the id of the actor.
     *
     * @var array<string, bool>
     */
    private array $userLookups = [];

    public function __construct(
        private readonly InboxesApi $inboxes,
        private readonly AssignmentReader $assignments,
        private readonly UserReader $users,
        private readonly ActorOriginReader $origins,
        private readonly OutsiderTurnLimit $limit,
        private readonly ActorResolver $actors,
    ) {}

    /**
     * Whether a reaction of the actor in the inbox starts a turn of the reader: one of a user, or of the reader's parent
     * in the inbox of its assignment while that work still stands.
     */
    public function isTriggeredBy(string $actorId, string $inboxId, string $readerId): bool
    {
        $assignment = AgentAssignment::query()
            ->forChildActor($readerId)
            ->forInbox($inboxId)
            ->forParentActor($actorId)
            ->option();

        return $assignment
            ->map($this->isActive(...))
            ->getOrCall(fn (): bool => $this->isUser($actorId));
    }

    /**
     * Whether the actor is a user; an agent, the journal and anyone who was deleted is not.
     */
    public function isUser(string $actorId): bool
    {
        return $this->userLookups[$actorId] ??= ! JournalActor::hasId($actorId) && $this->users->among([$actorId]) !== [];
    }

    /**
     * Whether a user wrote one of the messages.
     *
     * @param  list<string>  $messageIds
     * @return bool
     */
    public function isAnyFromUser(array $messageIds): bool
    {
        if ($messageIds === []) {
            return false;
        }

        $messages = $this->inboxes->findMessages(MessageFilters::all()->only($messageIds), new MessageHeaders());

        return array_any(self::writerIdsOf($messages), $this->isUser(...));
    }

    /**
     * Whether a user who may write in the inbox typed one of the messages on a page. What the journal writes in a
     * user's name, such as the answer to a question, is not typed.
     *
     * @param  list<string>  $messageIds
     * @param  string  $inboxId
     * @return bool
     */
    public function isAnyTypedByWriterOf(array $messageIds, string $inboxId): bool
    {
        if ($messageIds === []) {
            return false;
        }

        $messages = $this->inboxes->findMessages(MessageFilters::all()->only($messageIds), new MessageHeaders());
        $typed = $messages->filter(static fn (MessageHeader $message): bool => $message->isFromPage);

        return array_any(self::writerIdsOf($typed), $this->isUserWritingIn(?, $inboxId));
    }

    /**
     * Whether the actor is a user, an agent or the journal; someone of another journal and anyone who was deleted is
     * none of them, so what they write waits and holds no turn.
     */
    public function isFromHere(string $actorId): bool
    {
        return $actorId === JournalActor::ID || self::agentIdsAmong([$actorId]) !== [] || $this->isUser($actorId);
    }

    /**
     * Whether one of the two agents is above the other: the one that started it, the one that started that, and so on.
     */
    public function isFamily(string $actorId, string $otherActorId): bool
    {
        return Agent::query()->above($actorId)->forActorId($otherActorId)->exists()
            || Agent::query()->above($otherActorId)->forActorId($actorId)->exists();
    }

    /**
     * Whether the message starts a reply of the reader.
     */
    public function isTrigger(string $messageId, Actor $reader, bool $canIncludeReplies = true): bool
    {
        return $this->triggerOf($messageId, $reader, $canIncludeReplies)->isDefined();
    }

    /**
     * The message when it starts a reply of the reader; none when it starts none.
     *
     * @param  string  $messageId
     * @param  Actor  $reader
     * @param  bool  $canIncludeReplies
     * @return Option<MessageHeader>
     */
    public function triggerOf(string $messageId, Actor $reader, bool $canIncludeReplies = true): Option
    {
        $filters = MessageFilters::all()->only($messageId);
        $message = $this->inboxes->findMessages($filters, new MessageHeaders());

        return Option::fromValue(array_first($this->triggersOn($message, $reader, $canIncludeReplies)));
    }

    /**
     * The newest message in each inbox that waits for the actor and starts a reply, read a page at a time.
     *
     * @param  Actor  $actor
     * @return list<MessageHeader>
     */
    public function triggersFor(Actor $actor): array
    {
        $newestPerInbox = [];

        foreach ($this->waitingPagesFor($actor) as $page) {
            foreach ($this->triggersOn($page, $actor) as $message) {
                $newestPerInbox[$message->inboxId] = $message;
            }
        }

        return array_values($newestPerInbox);
    }

    /**
     * The newest message in the inbox that waits for the actor and would start a reply, were it not that too many came
     * from elsewhere in an hour; none when nothing is held back.
     *
     * @param  Actor  $actor
     * @param  string  $inboxId
     * @return Option<MessageHeader>
     */
    public function heldFor(Actor $actor, string $inboxId): Option
    {
        $waiting = $this->inboxes->findMessages(
            MessageFilters::inInbox($inboxId)->unreadBy($actor)->last(self::PAGE_SIZE),
            new MessageHeaders(),
        );

        $origins = $this->origins->originsOf(self::writerIdsOf($waiting));
        $outsiderIds = array_keys($origins);
        $held = $waiting->whereIn('actorId', $outsiderIds)->filter($this->limit->holds(...));

        if ($held->isEmpty()) {
            return new None();
        }

        return Option::fromValue(array_last($this->wantedOf($held, $actor, $origins)));
    }

    /**
     * The messages that wait for the actor in all its inboxes, a page at a time.
     *
     * @param  Actor  $actor
     * @return Generator<int, Collection<string, covariant MessageHeader>>
     */
    private function waitingPagesFor(Actor $actor): Generator
    {
        $filters = MessageFilters::all()->unreadBy($actor)->first(self::PAGE_SIZE);
        $page = $this->inboxes->findMessages($filters, new MessageHeaders());

        while ($page->isNotEmpty()) {
            yield $page;

            $last = $page->last();

            $page = $this->inboxes->findMessages(
                $filters->after(ChronologicalPosition::at($last->createdAt, $last->id)),
                new MessageHeaders(),
            );
        }
    }

    /**
     * The messages that start a reply of the reader: those that want one, without what comes too often from elsewhere.
     *
     * @param  Collection<string, covariant MessageHeader>  $messages
     * @param  Actor  $reader
     * @param  bool  $canIncludeReplies
     * @return list<MessageHeader>
     */
    private function triggersOn(Collection $messages, Actor $reader, bool $canIncludeReplies = true): array
    {
        $origins = $this->origins->originsOf(self::writerIdsOf($messages));

        return array_values(array_filter(
            $this->wantedOf($messages, $reader, $origins, $canIncludeReplies),
            fn (MessageHeader $message): bool => ! array_key_exists($message->actorId, $origins)
                || ! $this->limit->holds($message),
        ));
    }

    /**
     * The messages that want a reply of the reader. Between an agent and its child agent those are the parent's while
     * that work still stands, and the child agent's answers.
     *
     * @param  Collection<string, covariant MessageHeader>  $messages
     * @param  Actor  $reader
     * @param  array<string, ActorOrigin>  $origins
     * @param  bool  $canIncludeReplies
     * @return list<MessageHeader>
     */
    private function wantedOf(
        Collection $messages,
        Actor $reader,
        array $origins,
        bool $canIncludeReplies = true,
    ): array {
        $writerIds = self::writerIdsOf($messages);

        if ($writerIds === [JournalActor::ID] || $writerIds === []) {
            return $messages->values()->all();
        }

        $inboxIds = $messages->pluck('inboxId')->unique()->values()->all();
        $assignments = $this->assignmentsIn($inboxIds);
        $messageIds = $messages->keys()->values()->all();
        $filters = MessageFilters::all()->only($messageIds);
        $addressedIds = $messageIds;
        $replyIds = [];

        if ($canIncludeReplies) {
            $addressedIds = $this->inboxes->findMessages($filters->addressedTo($reader), new Ids());
            $replyIds = $this->inboxes->findMessages($filters->replying(), new Ids());
        }

        $outsideAgents = array_filter($origins, static fn (ActorOrigin $origin): bool => $origin->isAgent);
        $agentIds = [...self::agentIdsAmong($writerIds), ...array_keys($outsideAgents)];

        $this->noteAsNoUsers($agentIds);

        $knownIds = [...$agentIds, ...array_keys($origins), JournalActor::ID];
        $otherIds = array_values(array_diff($writerIds, $knownIds));

        if ($otherIds !== []) {
            array_push($knownIds, ...$this->userIdsAmong($otherIds));
        }

        if ($agentIds !== [] && $replyIds !== []) {
            $followUpIds = $this->inboxes->findMessages($filters->followingUp(), new Ids());
        } else {
            $followUpIds = [];
        }

        $triggers = [];

        foreach ($messages->whereIn('actorId', $knownIds) as $message) {
            $isAgents = in_array($message->actorId, $agentIds, true);
            $isAddressed = ! $isAgents || in_array($message->id, $addressedIds, true);

            if ($isAgents && in_array($message->id, $followUpIds, true)) {
                if ($isAddressed) {
                    $triggers[] = $message;
                }

                continue;
            }

            $isTrigger = Option::fromValue($assignments->first(self::sharedBy($message, $reader)))
                ->map($this->isTriggerOf(?, $message, $replyIds))
                ->getOrElse($isAddressed);

            if ($isTrigger) {
                $triggers[] = $message;
            }
        }

        return $triggers;
    }

    /**
     * The assignments of the messages being checked, sharing the single-inbox read with other states of the walk.
     *
     * @param  list<string>  $inboxIds
     * @return Collection<int, AgentAssignment>
     */
    private function assignmentsIn(array $inboxIds): Collection
    {
        if (count($inboxIds) === 1) {
            return new Collection(iterator_to_array($this->assignments->inInbox($inboxIds[0]), false));
        }

        return AgentAssignment::query()->forInboxes($inboxIds)->get();
    }

    /**
     * Who wrote the messages.
     *
     * @param  Collection<string, covariant MessageHeader>  $messages
     * @return list<string>
     */
    private static function writerIdsOf(Collection $messages): array
    {
        return $messages->pluck('actorId')->unique()->values()->all();
    }

    /**
     * Whether the actor is a user who may write in the inbox.
     */
    private function isUserWritingIn(string $actorId, string $inboxId): bool
    {
        if (! $this->isUser($actorId)) {
            return false;
        }

        $filters = InboxFilters::writableBy($this->actors->actorOf($actorId))->only($inboxId);

        return $this->inboxes->exists($filters);
    }

    /**
     * Keeps that none of the agents is a user, so asking later reads no users.
     *
     * @param  list<string>  $agentIds
     */
    private function noteAsNoUsers(array $agentIds): void
    {
        foreach ($agentIds as $agentId) {
            $this->userLookups[$agentId] = false;
        }
    }

    /**
     * Those of the actors that are agents.
     *
     * @param  list<string>  $actorIds
     * @return list<string>
     */
    private static function agentIdsAmong(array $actorIds): array
    {
        return Agent::query()->forActorIds($actorIds)->pluck('actor_id')->map(strval(...))->values()->all();
    }

    /**
     * Those of the actors that are users.
     *
     * @param  list<string>  $actorIds
     * @return list<string>
     */
    private function userIdsAmong(array $actorIds): array
    {
        $userIds = array_map(static fn (Actor $user): string => $user->actorId(), $this->users->among($actorIds));

        foreach ($actorIds as $actorId) {
            $this->userLookups[$actorId] = in_array($actorId, $userIds, true);
        }

        return $userIds;
    }

    /**
     * The question whether an assignment is the work between the writer of the message and the reader.
     *
     * @param  MessageHeader  $message
     * @param  Actor  $reader
     * @return Closure(AgentAssignment): bool
     */
    private static function sharedBy(MessageHeader $message, Actor $reader): Closure
    {
        $readerId = $reader->actorId();

        return static fn (AgentAssignment $work): bool => $work->isBetween(
            $message->inboxId,
            $message->actorId,
            $readerId,
        );
    }

    /**
     * Whether the message starts a turn between the two of the assignment: one of its giver while the work stands, and
     * one of the child agent only among the answers.
     *
     * @param  AgentAssignment  $work
     * @param  MessageHeader  $message
     * @param  list<string>  $replyIds
     * @return bool
     */
    private function isTriggerOf(AgentAssignment $work, MessageHeader $message, array $replyIds): bool
    {
        if ($work->isGivenBy($message->actorId)) {
            return $this->isActive($work);
        }

        return in_array($message->id, $replyIds, true);
    }

    /**
     * Whether the work of the assignment still stands.
     */
    private function isActive(AgentAssignment $assignment): bool
    {
        return $this->assignments->isActive($assignment->asResource());
    }
}
