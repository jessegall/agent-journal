<?php

declare(strict_types=1);

namespace App\Messages\Contracts;

use App\Messages\Data\ReplyRecoveryCursor;
use App\Messages\Models\Message;
use Illuminate\Database\Eloquent\Collection;

/**
 * Something messages are sent to; a message to it is stored in its inbox, and it answers what it has not read.
 */
interface MessageReceiver extends MessageParticipant
{
    /**
     * @return Collection<int, Message>
     */
    public function unreadMessages(int $limit): Collection;

    /**
     * How many messages the receiver has not read yet.
     */
    public function unreadMessageCount(): int;

    /**
     * Whether the message is one the receiver has not read yet.
     */
    public function hasUnreadMessage(string $messageId): bool;

    /**
     * @return list<string>
     */
    public function unreadInboxIds(string|null $after, int $limit): array;

    /**
     * @return list<Message>
     */
    public function grantedUnansweredMessages(ReplyRecoveryCursor|null $after, int $limit): array;

    /**
     * @param  list<string>  $inboxIds
     * @return array<string, int>
     */
    public function unreadCountsIn(array $inboxIds): array;

    /**
     * @return Collection<int, Message>
     */
    public function messagesAwaitingDeliveryIn(string $turnId): Collection;
}
