<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Messages;

use Domain\Core\Agents\Models\Agent;
use Domain\Core\Inboxes\Dto\WaitingMessage;

/**
 * Which messages start an agent's reply: a message a user wrote, never one of another agent, so two agents in one inbox
 * do not answer each other forever.
 */
final readonly class ReplyTriggerResolver
{
    /**
     * Whether a message of the writer starts a reply.
     */
    public function isTriggeredBy(string $writerId): bool
    {
        return Agent::query()->ofActorIds([$writerId])->doesntExist();
    }

    /**
     * The newest of the waiting messages in each inbox that starts a reply, one for each inbox.
     *
     * @param  list<WaitingMessage>  $waiting
     * @return list<WaitingMessage>
     */
    public function triggersOf(array $waiting): array
    {
        $agentIds = $this->agentWriterIdsOf($waiting);
        $newestPerInbox = [];

        foreach ($waiting as $message) {
            if (! in_array($message->writerId, $agentIds, true)) {
                $newestPerInbox[$message->inboxId] = $message;
            }
        }

        return array_values($newestPerInbox);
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
