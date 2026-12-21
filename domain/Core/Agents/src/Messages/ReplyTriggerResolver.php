<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Messages;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ChronologicalPosition;
use App\Engine\Options\None;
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
 * Which messages start an agent's reply: those of a user, and the questions and first answers of another agent. An answer
 * to an answer starts none, so two agents never answer each other forever.
 */
final readonly class ReplyTriggerResolver
{
    /**
     * How many waiting messages one page reads.
     */
    private const int PAGE_SIZE = 50;

    public function __construct(private InboxesApi $inboxes, private AssignmentReader $assignments) {}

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
     * Whether the actor is a user and no agent.
     */
    public function isUser(string $actorId): bool
    {
        return Agent::query()->forActorIds([$actorId])->doesntExist();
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
     * The messages that start a reply of the reader. Between an agent and its subagent the parent's do, while that
     * work still stands, and the subagent's answer to it.
     *
     * @param  Collection<string, covariant MessageHeader>  $messages
     * @param  Actor  $reader
     * @return list<MessageHeader>
     */
    private function triggersOn(Collection $messages, Actor $reader): array
    {
        $inboxIds = $messages->pluck('inboxId')->unique()->values()->all();
        $assignments = AgentAssignment::query()->forInboxes($inboxIds)->get();
        $filters = MessageFilters::acrossInboxes()->only($messages->keys()->values()->all())->addressedTo($reader);
        $addressedIds = $this->inboxes->messageHeaders($filters)->keys()->all();
        $agentIds = $this->agentWriterIdsOf($messages);
        $triggers = [];

        foreach ($messages as $message) {
            $isAgents = in_array($message->actorId, $agentIds, true);
            $isAddressed = ! $isAgents || in_array($message->id, $addressedIds, true);

            $isTrigger = Option::fromValue($assignments->first(self::sharedBy($message, $reader)))
                ->map(fn (AgentAssignment $work): bool => $this->isOwedTo($message, $work) || ($isAddressed && ! $work->isGivenBy($message->actorId)))
                ->getOrElse($isAddressed);

            if ($isTrigger) {
                $triggers[] = $message;
            }
        }

        return $triggers;
    }

    /**
     * The ids of the writers of the messages that are agents.
     *
     * @param  Collection<string, covariant MessageHeader>  $waiting
     * @return list<string>
     */
    private function agentWriterIdsOf(Collection $waiting): array
    {
        $writerIds = $waiting->pluck('actorId')->unique()->values()->all();

        return Agent::query()->forActorIds($writerIds)->pluck('actor_id')->map(strval(...))->values()->all();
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
     * Whether the message comes from who gave the work, while it still stands.
     */
    private function isOwedTo(MessageHeader $message, AgentAssignment $work): bool
    {
        return $work->isGivenBy($message->actorId) && $this->isActive($work);
    }

    /**
     * Whether the work of the assignment still stands.
     */
    private function isActive(AgentAssignment $assignment): bool
    {
        return $this->assignments->isActive($assignment->asResource());
    }
}
