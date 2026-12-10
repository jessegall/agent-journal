<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Concerns;

use App\Deprecated\Actors\Contracts\DefaultInboxHolder;
use App\Inboxes\Models\InboxMember;
use App\Messages\Contracts\MessageParticipant;
use App\Messages\Contracts\MessageReceiver;
use App\Messages\Data\ReplyRecoveryCursor;
use App\Messages\Models\Message;
use App\Deprecated\Support\IdList;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

/**
 * An actor model's side of messages: it is named by its actor type and id, attached to inboxes through its
 * memberships, and receives in the forwarding inbox it is attached to, otherwise in its default inbox.
 *
 * @phpstan-require-implements DefaultInboxHolder
 * @phpstan-require-implements MessageParticipant
 * @phpstan-require-implements MessageReceiver
 *
 * @deprecated
 */
trait ParticipatesInMessages
{
    public function participantType(): string
    {
        return $this->actorType();
    }

    public function participantId(): string
    {
        return $this->actorId();
    }

    /**
     * @return HasMany<InboxMember, $this>
     */
    public function inboxMemberships(): HasMany
    {
        return $this->hasMany(InboxMember::class, 'actor_id')->where('actor_type', $this->actorType());
    }

    /**
     * The messages of the inboxes the participant is in now.
     *
     * @return HasManyThrough<Message, InboxMember, $this>
     */
    public function inboxMessages(): HasManyThrough
    {
        $key = $this->getKeyName();

        return $this->hasManyThrough(Message::class, InboxMember::class, 'actor_id', 'inbox_id', $key, 'inbox_id')
            ->where('inbox_members.actor_type', $this->actorType())
            ->whereNull('inbox_members.left_at');
    }

    /**
     * The participant's unread messages, oldest inbox and number first.
     *
     * @return Collection<int, Message>
     */
    public function unreadMessages(int $limit): Collection
    {
        return $this->inboxMessages()->unreadBy($this)->limit($limit)->get();
    }

    public function unreadMessageCount(): int
    {
        return $this->inboxMessages()->unreadBy($this)->count();
    }

    public function hasUnreadMessage(string $messageId): bool
    {
        return $this->inboxMessages()->unreadBy($this)->whereKey($messageId)->exists();
    }

    /**
     * The inboxes holding the participant's unread messages, a page after the inbox given.
     *
     * @return list<string>
     */
    public function unreadInboxIds(string|null $after, int $limit): array
    {
        $inboxes = $this->inboxMessages()->unreadBy($this)->unreadInboxPage($after)->limit($limit)->pluck('messages.inbox_id');

        return iterator_to_array($inboxes->map(strval(...)), false);
    }

    /**
     * The messages the participant was granted and has not answered, a page after the cursor.
     *
     * @return list<Message>
     */
    public function grantedUnansweredMessages(ReplyRecoveryCursor|null $after, int $limit): array
    {
        return array_values($this->inboxMessages()->grantedUnansweredBy($this)->replyPage($after)->limit($limit)->get()->all());
    }

    /**
     * The count of unread messages in each of these inboxes that has any.
     *
     * @param  string|list<string>  ...$inboxIds
     * @return array<string, int>
     */
    public function unreadCountsIn(array|string ...$inboxIds): array
    {
        $flatInboxIds = IdList::flatten($inboxIds);

        $counts = $this->inboxMessages()
            ->unreadBy($this)
            ->inInboxes($flatInboxIds)
            ->countUnreadPerInbox()
            ->limit(count($flatInboxIds));

        return array_map(intval(...), $counts->pluck('unread_count', 'messages.inbox_id')->all());
    }

    /**
     * The unread messages of the participant that a run in the turn was to deliver.
     *
     * @return Collection<int, Message>
     */
    public function messagesAwaitingDeliveryIn(string $turnId): Collection
    {
        return $this->inboxMessages()->unreadBy($this)->awaitingDelivery()->ofTurnOrigins($this, $turnId)
            ->limit(Message::FAILED_DELIVERY_LIMIT)->get();
    }
}
