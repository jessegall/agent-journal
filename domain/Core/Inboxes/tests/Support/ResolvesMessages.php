<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Support;

use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\MessageFilters;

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
     * @return list<MessageContract>
     */
    protected function messagesIn(string $inboxId): array
    {
        return $this->domain(InboxesApi::class)
            ->findMessages(MessageFilters::inInbox($inboxId)->last(self::READ_LIMIT))
            ->reverse()
            ->values()
            ->all();
    }

    /**
     * The messages the actor wrote in the inbox, the last first.
     *
     * @param  string  $inboxId
     * @param  string  $actorId
     * @return list<MessageContract>
     */
    protected function messagesWrittenBy(string $inboxId, string $actorId): array
    {
        $messages = array_filter(
            $this->messagesIn($inboxId),
            static fn (MessageContract $message): bool => $message->actorId === $actorId,
        );

        return array_values($messages);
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
        return array_map(
            static fn (MessageContract $message): string => $message->body,
            $this->messagesWrittenBy($inboxId, $actorId),
        );
    }
}
