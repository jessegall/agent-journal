<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Support;

use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Models\Message;
use PhpOption\None;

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
     * @return list<Message>
     */
    protected function messagesIn(string $inboxId): array
    {
        return $this->domain(InboxesApi::class)->messagesBefore($inboxId, None::create(), self::READ_LIMIT)->all();
    }

    /**
     * The messages the actor wrote in the inbox, the last first.
     *
     * @param  string  $inboxId
     * @param  string  $actorId
     * @return list<Message>
     */
    protected function messagesWrittenBy(string $inboxId, string $actorId): array
    {
        return array_values(array_filter($this->messagesIn($inboxId), static fn (Message $message): bool => $message->actor_id === $actorId));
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
        return array_map(static fn (Message $message): string => $message->body, $this->messagesWrittenBy($inboxId, $actorId));
    }
}
