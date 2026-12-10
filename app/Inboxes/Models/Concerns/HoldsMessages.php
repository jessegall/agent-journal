<?php

declare(strict_types=1);

namespace App\Inboxes\Models\Concerns;

use App\Inboxes\Models\Inbox;
use App\Messages\Contracts\MessageParticipant;
use App\Messages\Models\Message;
use App\Support\IdList;
use Illuminate\Database\Eloquent\Collection;
use PhpOption\Option;

/**
 * An inbox's answers about the messages it holds, for one reader or by number.
 *
 * @phpstan-require-extends Inbox
 *
 * @deprecated
 */
trait HoldsMessages
{
    /**
     * The message of this number; refused when the inbox has none.
     */
    public function messageNumbered(int $number): Message
    {
        return $this->messages()->withNumber($number)->firstOrFail();
    }

    /**
     * The reader's unread messages here, oldest first.
     *
     * @return Collection<int, Message>
     */
    public function unreadMessagesOf(MessageParticipant $reader, int $limit): Collection
    {
        return $this->messages()->unreadBy($reader)->limit($limit)->get();
    }

    public function unreadMessageCountOf(MessageParticipant $reader): int
    {
        return $this->messages()->unreadBy($reader)->count();
    }

    /**
     * The messages among these ids the reader has not read, in id order.
     *
     * @param  string|list<string>  ...$ids
     * @return Collection<int, Message>
     */
    public function unreadMessagesAmong(MessageParticipant $reader, array|string ...$ids): Collection
    {
        $flatIds = IdList::flatten($ids);

        return $this->messages()->unreadBy($reader)->whereKey($flatIds)->reorder('messages.id')->get();
    }

    /**
     * The message of this id when the reader holds a grant on it and has not answered it.
     *
     * @return Option<Message>
     */
    public function grantedUnansweredMessageOf(MessageParticipant $reader, string $messageId): Option
    {
        $message = $this->messages()->grantedUnansweredBy($reader)->whereKey($messageId)->first();

        return Option::fromValue($message);
    }

    public function isMessageRepliedBy(int $number, MessageParticipant $sender): bool
    {
        return $this->messages()->withNumber($number)->repliedToBy($sender)->exists();
    }

    /**
     * A page of the reader's history here, newest first, below the number given.
     *
     * @return Collection<int, Message>
     */
    public function messageHistoryOf(MessageParticipant $reader, int $limit, int|null $beforeNumber = null): Collection
    {
        $history = $this->messages()->historyOf($reader, $this->id)->limit($limit);

        if ($beforeNumber !== null) {
            $history->numberedBelow($beforeNumber);
        }

        return $history->get();
    }

    /**
     * The ids, among these, of the messages the reader read.
     *
     * @param  string|list<string>  ...$ids
     * @return list<string>
     */
    public function messageIdsReadBy(MessageParticipant $reader, array|string ...$ids): array
    {
        $flatIds = IdList::flatten($ids);

        $read = $this->messages()->whereKey($flatIds)->readBy($reader)->pluck('messages.id');

        return iterator_to_array($read->map(strval(...)), false);
    }

    /**
     * The ids, among these, of the messages someone other than the reader read.
     *
     * @param  string|list<string>  ...$ids
     * @return list<string>
     */
    public function messageIdsReadByOthersThan(MessageParticipant $reader, array|string ...$ids): array
    {
        $flatIds = IdList::flatten($ids);

        $read = $this->messages()->whereKey($flatIds)->readByOthersThan($reader)->pluck('messages.id');

        return iterator_to_array($read->map(strval(...)), false);
    }

    /**
     * The ids, among these, of the messages someone other than the reader replied to here.
     *
     * @param  string|list<string>  ...$ids
     * @return list<string>
     */
    public function messageIdsRepliedToByOthersThan(MessageParticipant $reader, array|string ...$ids): array
    {
        $flatIds = IdList::flatten($ids);

        $replied = $this->messages()->replying($flatIds)->whereNotSender($reader)->pluck('target_message_id');

        return iterator_to_array($replied->map(strval(...))->uniqueStrict(), false);
    }
}
