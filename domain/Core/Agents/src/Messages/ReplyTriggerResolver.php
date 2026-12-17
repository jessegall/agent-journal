<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Messages;

use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Agents\Models\Agent;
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

    public function __construct(private InboxesApi $inboxes) {}

    /**
     * Whether a message of the writer starts a reply.
     */
    public function isTriggeredBy(string $writerId): bool
    {
        return Agent::query()->ofActorIds([$writerId])->doesntExist();
    }

    /**
     * The newest message in each inbox that waits for the actor and starts a reply, read a page at a time.
     *
     * @return list<WaitingMessage>
     */
    public function triggersFor(Actor $actor): array
    {
        $newestPerInbox = [];
        $number = 0;

        do {
            $page = $this->inboxes->waitingMessagesAfter($actor, $number, self::PAGE_SIZE);

            foreach ($this->triggersOn($page) as $message) {
                $newestPerInbox[$message->inboxId] = $message;
            }

            $number = array_last($page)->number ?? $number;
        } while (count($page) === self::PAGE_SIZE);

        return array_values($newestPerInbox);
    }

    /**
     * The messages of one page that start a reply: those no agent wrote.
     *
     * @param  list<WaitingMessage>  $page
     * @return list<WaitingMessage>
     */
    private function triggersOn(array $page): array
    {
        $agentIds = $this->agentWriterIdsOf($page);

        return collect($page)
            ->reject(static fn (WaitingMessage $message): bool => in_array($message->writerId, $agentIds, true))
            ->values()
            ->all();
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

        return Agent::query()->ofActorIds($writerIds)->pluck('actor_id')->map(strval(...))->values()->all();
    }

    /**
     * Who wrote the message.
     */
    private static function writerOf(WaitingMessage $message): string
    {
        return $message->writerId;
    }
}
