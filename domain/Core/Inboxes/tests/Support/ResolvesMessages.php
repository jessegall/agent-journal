<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Support;

use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Resources\MessageResource;

/**
 * Reads the messages written in an inbox through the Inboxes API.
 */
trait ResolvesMessages
{
    /**
     * The read limit.
     */
    private const int READ_LIMIT = 100;

    /**
     * The messages written in the inbox, the last first.
     *
     * @param  string  $inboxId
     * @return list<MessageResource>
     */
    protected function messagesIn(string $inboxId): array
    {
        return $this->domain(InboxesApi::class)->messagesBefore($inboxId, self::READ_LIMIT)->all();
    }

    /**
     * The messages the actor wrote in the inbox, the last first.
     *
     * @param  string  $inboxId
     * @param  string  $actorId
     * @return list<MessageResource>
     */
    protected function messagesWrittenBy(string $inboxId, string $actorId): array
    {
        return array_values(array_filter($this->messagesIn($inboxId), static fn (MessageResource $message): bool => $message->actorId === $actorId));
    }

    /**
     * The bodies of the messages the actor wrote in the inbox.
     *
     * @param  string  $inboxId
     * @param  string  $actorId
     * @return list<string>
     */
    protected function bodiesWrittenBy(string $inboxId, string $actorId): array
    {
        return array_map(static fn (MessageResource $message): string => $message->body, $this->messagesWrittenBy($inboxId, $actorId));
    }
}
