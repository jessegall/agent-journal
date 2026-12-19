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
 * Which messages start an agent's reply: a message a user wrote, never one of another agent, so two agents in one inbox
 * do not answer each other forever.
 */
final readonly class ReplyTriggerResolver
{
    /**
     * How many waiting messages one page reads.
     */
    private const int PAGE_SIZE = 50;

    public function __construct(private InboxesApi $inboxes, private AssignmentReader $assignments) {}

    /**
     * Whether a message of the writer in the inbox starts a reply of the reader: one no agent wrote, or the brief or a
     * question of the reader's parent in the inbox of its assignment while that work still stands.
     */
    public function isTriggeredBy(string $writerId, string $inboxId, string $readerId): bool
    {
        $assignment = AgentAssignment::query()
            ->forChildActor($readerId)
            ->forInbox($inboxId)
            ->forParentActor($writerId)
            ->option();

        return $assignment
            ->map($this->isActive(...))
            ->getOrCall(static fn (): bool => Agent::query()->forActorIds([$writerId])->doesntExist());
    }

    /**
     * The newest message in each inbox that waits for the actor and starts a reply, read a page at a time.
     *
     * @param  Actor  $actor
     * @return list<MessageHeader>
     */
    public function triggersFor(Actor $actor): array
    {
        $assignment = AgentAssignment::query()->forChildActor($actor->actorId())->option();
        $isActive = $assignment->filter($this->isActive(...))->isDefined();
        $newestPerInbox = [];

        foreach ($this->waitingPagesFor($actor) as $page) {
            foreach ($this->triggersOn($page, $isActive, $assignment) as $message) {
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
        $waiting = MessageFilters::acrossInboxes()->waitingFor($actor)->first(self::PAGE_SIZE);
        $page = $this->inboxes->messageHeaders($waiting);

        while ($page->isNotEmpty()) {
            yield $page;

            $last = $page->last();

            $page = $this->inboxes->messageHeaders(
                $waiting->after(ChronologicalPosition::at($last->createdAt, $last->id)),
            );
        }
    }

    /**
     * The messages of one page that start a reply: those no agent wrote, and those of the reader's parent in the inbox
     * of its assignment while that work still stands.
     *
     * @param  Collection<string, covariant MessageHeader>  $page
     * @param  bool  $isActive  whether that work still stands
     * @param  Option<AgentAssignment>  $assignment  the work the reader was given
     * @return list<MessageHeader>
     */
    private function triggersOn(Collection $page, bool $isActive, Option $assignment = new None()): array
    {
        $agentIds = $this->agentWriterIdsOf($page);
        $triggers = [];

        foreach ($page as $message) {
            $isFromParent = $assignment->filter(self::briefedBy($message))->isDefined();
            $isFromUser = ! in_array($message->actorId, $agentIds, true);

            $isTrigger = $isFromParent ? $isActive : $isFromUser;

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
     * The question whether an assignment is the one whose parent wrote the message in its inbox.
     *
     * @param  MessageHeader  $message
     * @return Closure(AgentAssignment): bool
     */
    private static function briefedBy(MessageHeader $message): Closure
    {
        return static fn (AgentAssignment $assignment): bool => $assignment->isBriefedIn(
            $message->inboxId,
            $message->actorId,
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
