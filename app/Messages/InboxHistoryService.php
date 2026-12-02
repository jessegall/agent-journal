<?php

declare(strict_types=1);

namespace App\Messages;

use App\Messages\Contracts\MessageParticipant;
use App\Messages\Models\Message;
use Illuminate\Database\Eloquent\Collection;

/**
 * The history of one of a reader's inboxes, a page at a time from the newest message back: only the messages the reader
 * saw from when it joined, read or not, and reading them marks nothing read.
 */
final readonly class InboxHistoryService
{
    /**
     * The newest page of the inbox.
     *
     * @return list<ShownMessage>
     */
    public function newest(MessageParticipant $reader, string $inboxId, int $limit): array
    {
        return self::shown(Message::findNewestOf($reader, $inboxId, $limit));
    }

    /**
     * The page of the inbox just before the message numbered so.
     *
     * @return list<ShownMessage>
     */
    public function before(MessageParticipant $reader, string $inboxId, int $number, int $limit): array
    {
        return self::shown(Message::findBeforeOf($reader, $inboxId, $number, $limit));
    }

    /**
     * @param  Collection<int, Message>  $messages
     * @return list<ShownMessage>
     */
    private static function shown(Collection $messages): array
    {
        return array_values($messages->map(ShownMessage::of(...))->all());
    }
}
