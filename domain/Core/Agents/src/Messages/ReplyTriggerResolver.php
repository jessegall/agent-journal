<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Messages;

use App\Engine\Actors\Contracts\Actor;
use Closure;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\AgentAssignment;
use Domain\Core\Inboxes\Dto\WaitingMessage;
use Domain\Core\Inboxes\InboxesApi;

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
            ->map($this->assignments->isActive(...))
            ->getOrCall(static fn (): bool => Agent::query()->forActorIds([$writerId])->doesntExist());
    }

    /**
     * The newest message in each inbox that waits for the actor and starts a reply, read a page at a time.
     *
     * @param  Actor  $actor
     * @return list<WaitingMessage>
     */
    public function triggersFor(Actor $actor): array
    {
        $newestPerInbox = [];
        $number = 0;

        do {
            $page = $this->inboxes->waitingMessagesAfter($actor, $number, self::PAGE_SIZE);

            foreach ($this->triggersOn($page, $actor->getKey()) as $message) {
                $newestPerInbox[$message->inboxId] = $message;
            }

            $number = array_last($page)->number ?? $number;
        } while (count($page) === self::PAGE_SIZE);

        return array_values($newestPerInbox);
    }

    /**
     * The messages of one page that start a reply: those no agent wrote, and those of the reader's parent in the inbox
     * of its assignment while that work still stands.
     *
     * @param  list<WaitingMessage>  $page
     * @param  string  $readerId
     * @return list<WaitingMessage>
     */
    private function triggersOn(array $page, string $readerId): array
    {
        $agentIds = $this->agentWriterIdsOf($page);
        $assignment = AgentAssignment::query()->forChildActor($readerId)->option();
        $isActive = $assignment->filter($this->assignments->isActive(...))->isDefined();
        $triggers = [];

        foreach ($page as $message) {
            $isFromParent = $assignment->filter(self::briefedBy($message))->isDefined();
            $isFromUser = ! in_array($message->writerId, $agentIds, true);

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
     * @param  list<WaitingMessage>  $waiting
     * @return list<string>
     */
    private function agentWriterIdsOf(array $waiting): array
    {
        $writers = array_map(self::writerOf(...), $waiting);
        $unique = array_unique($writers);
        $writerIds = array_values($unique);

        return Agent::query()->forActorIds($writerIds)->pluck('actor_id')->map(strval(...))->values()->all();
    }

    /**
     * Who wrote the message.
     */
    private static function writerOf(WaitingMessage $message): string
    {
        return $message->writerId;
    }

    /**
     * The question whether an assignment is the one whose parent wrote the message in its inbox.
     *
     * @param  WaitingMessage  $message
     * @return Closure(AgentAssignment): bool
     */
    private static function briefedBy(WaitingMessage $message): Closure
    {
        return static fn (AgentAssignment $assignment): bool => $assignment->isBriefedIn(
            $message->inboxId,
            $message->writerId,
        );
    }
}
