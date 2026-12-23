<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Messages;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\UserReader;
use App\Engine\Actors\JournalActor;
use App\Engine\Domains\ChronologicalPosition;
use App\Engine\Options\Option;
use Closure;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\AgentAssignment;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Core\Inboxes\MessageFilters;
use Generator;
use Illuminate\Support\Collection;

/**
 * Which messages start an agent's reply, including responses to an answer the agent requested.
 */
final readonly class ReplyTriggerResolver
{
    /**
     * How many waiting messages one page reads.
     */
    private const int PAGE_SIZE = 50;

    public function __construct(
        private InboxesApi $inboxes,
        private AssignmentReader $assignments,
        private UserReader $users,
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
        return $this->users->among([$actorId]) !== [];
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
     * Whether the message starts a reply of the reader.
     */
    public function isTrigger(string $messageId, Actor $reader): bool
    {
        $message = $this->inboxes->messageHeaders(MessageFilters::acrossInboxes()->only($messageId));

        return $this->triggersOn($message, $reader) !== [];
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
     * The messages that wait for the actor in all its inboxes, a page at a time.
     *
     * @param  Actor  $actor
     * @return Generator<int, Collection<string, covariant MessageHeader>>
     */
    private function waitingPagesFor(Actor $actor): Generator
    {
        $filters = MessageFilters::acrossInboxes()->waitingFor($actor)->first(self::PAGE_SIZE);
        $page = $this->inboxes->messageHeaders($filters);

        while ($page->isNotEmpty()) {
            yield $page;

            $last = $page->last();

            $page = $this->inboxes->messageHeaders(
                $filters->after(ChronologicalPosition::at($last->createdAt, $last->id)),
            );
        }
    }

    /**
     * The messages that start a reply of the reader: of users, agents and the journal, never of anyone else. Between an
     * agent and its subagent the parent's do, while that work still stands, and the subagent's answers.
     *
     * @param  Collection<string, covariant MessageHeader>  $messages
     * @param  Actor  $reader
     * @return list<MessageHeader>
     */
    private function triggersOn(Collection $messages, Actor $reader): array
    {
        $inboxIds = $messages->pluck('inboxId')->unique()->values()->all();
        $assignments = AgentAssignment::query()->forInboxes($inboxIds)->get();
        $filters = MessageFilters::acrossInboxes()->only($messages->keys()->values()->all());
        $addressedIds = $this->inboxes->messageHeaders($filters->addressedTo($reader))->keys()->all();
        $answerIds = $this->inboxes->messageHeaders($filters->replying())->keys()->all();
        $writerIds = $messages->pluck('actorId')->unique()->values()->all();
        $agentIds = self::agentIdsAmong($writerIds);
        $knownIds = [...$agentIds, ...$this->userIdsAmong($writerIds), JournalActor::ID];

        $followUpIds = $agentIds !== [] && $answerIds !== []
            ? $this->inboxes->messageHeaders($filters->followingUp())->keys()->all()
            : [];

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
                ->map(fn (AgentAssignment $work): bool => $work->isGivenBy($message->actorId)
                    ? $this->isActive($work)
                    : in_array($message->id, $answerIds, true))
                ->getOrElse($isAddressed);

            if ($isTrigger) {
                $triggers[] = $message;
            }
        }

        return $triggers;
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
        return array_map(static fn (Actor $user): string => $user->actorId(), $this->users->among($actorIds));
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
     * Whether the work of the assignment still stands.
     */
    private function isActive(AgentAssignment $assignment): bool
    {
        return $this->assignments->isActive($assignment->asResource());
    }
}
