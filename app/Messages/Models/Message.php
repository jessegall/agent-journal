<?php

declare(strict_types=1);

namespace App\Messages\Models;

use App\Actors\ActorReference;
use App\Actors\AttentionOrigin;
use App\Agents\Models\AgentSession;
use App\Inboxes\Models\Inbox;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Messages\Contracts\MessageParticipant;
use App\Messages\Data\ReplyRecoveryCursor;
use App\Messages\Enums\MessagePurpose;
use App\Messages\Events\MessageDeliveryChanged;
use App\Messages\Events\MessageHandlingAdvanced;
use App\Messages\Events\MessageSent;
use App\Messages\Resources\MessageResource;
use App\Records\Contracts\AuthoredModel;
use App\Records\Contracts\ReadableModel;
use App\Support\Eloquent\Accessor;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $id
 * @property string $inbox_id
 * @property string $sender_type
 * @property string $sender_id
 * @property string|null $driver_key
 * @property string $body
 * @property int $number
 * @property string|null $target_message_id
 * @property MessagePurpose $purpose
 * @property int $handling_revision
 * @property CarbonImmutable|null $delivered_at
 * @property CarbonImmutable|null $delivery_failed_at
 * @property string|null $delivery_failure
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Inbox $inbox
 * @property-read Collection<int, MessageReadEntry> $reads
 * @property-read int|null $reads_count
 * @property-read Collection<int, Message> $replies
 * @property-read int|null $replies_count
 * @property-read mixed $sender
 * @property-read Message|null $target
 *
 * @mixin \Eloquent
 */
final class Message extends JournalModel implements AuthoredModel, ReadableModel
{
    use BoundedReads;
    use Linkable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'purpose' => MessagePurpose::class,
            'delivered_at' => 'immutable_datetime',
            'delivery_failed_at' => 'immutable_datetime',
            'handling_revision' => 'integer',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Sends a message into the inbox, stored under the number the sender took from the locked inbox, as
     * a reply to the target when one is given.
     */
    public static function create(
        Inbox $inbox,
        int $number,
        ActorReference $from,
        string $body,
        self|null $target,
        MessagePurpose $purpose,
    ): self {
        $message = new self();
        $message->prepare($inbox, $number, $from, $body, $target, $purpose);
        $message->saveAndAssert();

        $message->raise(
            new MessageSent($message->id, $inbox->id, $message->number, $target?->id, $from),
        );

        return $message;
    }

    public function author(): ActorReference
    {
        return $this->sender;
    }

    // ----------[ Mutations ]----------

    /**
     * Moves the handling revision on, under the message's lock and before a new grant, so a competing grant from an
     * older snapshot fails its write and retries.
     */
    public function advanceHandlingRevision(): void
    {
        $this->handling_revision++;
        $this->saveAndAssert();
        $this->raise(new MessageHandlingAdvanced($this->id, $this->handling_revision));
    }

    /**
     * The message is in its agent's session now; a delivery is recorded once and never undone.
     */
    public function markDelivered(CarbonImmutable $at): void
    {
        if ($this->delivered_at !== null) {
            return;
        }

        $this->delivered_at = $at;
        $this->delivery_failed_at = null;
        $this->delivery_failure = null;
        $this->save();
        $this->raise(new MessageDeliveryChanged($this->id, $this->inbox_id));
    }

    /**
     * The delivery gave up for the reason, such as a run of the agent that failed; a delivered message keeps its
     * delivery.
     */
    public function failDelivery(string $reason, CarbonImmutable $at): void
    {
        if ($this->delivered_at !== null) {
            return;
        }

        $this->delivery_failed_at = $at;
        $this->delivery_failure = $reason;
        $this->save();
        $this->raise(new MessageDeliveryChanged($this->id, $this->inbox_id));
    }

    /**
     * A retry queues the message again: its failure and reason are cleared.
     */
    public function retryDelivery(): void
    {
        $this->delivery_failed_at = null;
        $this->delivery_failure = null;
        $this->save();
        $this->raise(new MessageDeliveryChanged($this->id, $this->inbox_id));
    }

    /**
     * Locks the messages for update until the transaction ends, in ascending id order so two readers never deadlock.
     *
     * @param  Collection<int, self>  $messages
     */
    public static function lockInIdOrder(Collection $messages): void
    {
        self::findLockedInIdOrder($messages);
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the message expects a reply from its readers: a notice of the journal itself is acted on, never replied to.
     */
    public function expectsReply(): bool
    {
        return ! $this->sender->isSameAs(ActorReference::system());
    }

    // ----------[ Transformers ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): MessageResource
    {
        return MessageResource::from($this);
    }

    // ----------[ Accessors ]----------

    /**
     * Who sent the message.
     *
     * @return Attribute<ActorReference, never>
     */
    protected function sender(): Attribute
    {
        return Accessor::get(fn () => ActorReference::fromStored($this->sender_type, $this->sender_id));
    }

    // ----------[ Relations ]----------

    /**
     * The message this one replies to.
     *
     * @return BelongsTo<self, $this>
     */
    public function target(): BelongsTo
    {
        return $this->belongsTo(self::class, 'target_message_id');
    }

    /**
     * Every message that replies to this one.
     *
     * @return HasMany<self, $this>
     */
    public function replies(): HasMany
    {
        return $this->hasMany(self::class, 'target_message_id');
    }

    /**
     * The inbox the message is stored in.
     *
     * @return BelongsTo<Inbox, $this>
     */
    public function inbox(): BelongsTo
    {
        return $this->belongsTo(Inbox::class);
    }

    /**
     * Every read of the message.
     *
     * @return HasMany<MessageReadEntry, $this>
     */
    public function reads(): HasMany
    {
        return $this->hasMany(MessageReadEntry::class);
    }

    /**
     * The files the message carries, whoever uploaded them, in the order they were kept.
     *
     * @return HasMany<Upload, $this>
     */
    public function uploads(): HasMany
    {
        return $this->hasMany(Upload::class)->acrossActors()->oldest('created_at');
    }

    // ----------[ Internals ]----------

    private function prepare(
        Inbox $inbox,
        int $number,
        ActorReference $from,
        string $body,
        self|null $target,
        MessagePurpose $purpose,
    ): void {
        $this->inbox_id = $inbox->id;
        $this->number = $number;
        $this->sender_type = $from->type;
        $this->sender_id = $from->id;
        $this->driver_key = self::driverKeyOf($from);
        $this->body = $body;
        $this->target_message_id = $target?->id;
        $this->purpose = $purpose;
    }

    // ----------[ Queries ]----------

    /**
     * The message of this id.
     */
    public static function findWithId(string $id): self
    {
        return self::query()->whereKey($id)->firstOrFail();
    }

    /**
     * @param Builder<*> $inboxes
     */
    public static function isInInboxQuery(string $id, Builder $inboxes): bool
    {
        return self::query()->whereKey($id)->inInboxQuery($inboxes)->exists();
    }

    /**
     * Whether the sender already replied to the message of this number in the inbox.
     */
    public static function isRepliedBy(string $inboxId, int $number, MessageParticipant $sender): bool
    {
        return self::query()->inInbox($inboxId)->withNumber($number)->repliedToBy($sender)->exists();
    }

    /**
     * These messages by their ids alone, each row locked for update in ascending id order.
     *
     * @param  Collection<int, self>  $messages
     * @return Collection<int, self>
     */
    public static function findLockedInIdOrder(Collection $messages): Collection
    {
        return self::query()->whereKey($messages->modelKeys())->inIdOrder()->lockForUpdate()->get(['id']);
    }

    /**
     * The newest messages sent in the window, in any inbox, newest first.
     *
     * @return Collection<int, self>
     */
    public static function findSentBetween(CarbonImmutable $from, CarbonImmutable $until, int $limit): Collection
    {
        return self::query()->sentBetween($from, $until)->newestNumberFirst()->limit($limit)->get();
    }

    /**
     * The newest messages of the inbox the reader saw from when it joined, newest first.
     *
     * @return Collection<int, self>
     */
    public static function findNewestOf(MessageParticipant $reader, string $inboxId, int $limit): Collection
    {
        return self::query()->historyOf($reader, $inboxId)->limit($limit)->get();
    }

    /**
     * The messages of the inbox the reader saw from when it joined that are numbered below the number, newest first.
     *
     * @return Collection<int, self>
     */
    public static function findBeforeOf(
        MessageParticipant $reader,
        string $inboxId,
        int $number,
        int $limit,
    ): Collection {
        return self::query()->historyOf($reader, $inboxId)->numberedBelow($number)->limit($limit)->get();
    }

    /**
     * The reader's unread messages in each of the inboxes, counted in one query; an inbox with none is left out.
     *
     * @param  list<string>  $inboxIds
     * @return array<string, int>
     */
    public static function resolveUnreadCountsIn(array $inboxIds, MessageParticipant $reader): array
    {
        return self::query()->inInboxes($inboxIds)->unreadBy($reader)
            ->countUnreadPerInbox()
            ->limit(count($inboxIds))
            ->pluck('unread_count', 'inbox_id')
            ->map(fn (mixed $count) => intval($count))
            ->all();
    }

    /**
     * @return list<string>
     */
    public static function resolveUnreadInboxIds(MessageParticipant $reader, string|null $after, int $limit): array
    {
        $inboxes = self::query()->unreadBy($reader)->unreadInboxPage($after)->limit($limit)
            ->pluck('inbox_id')->all();

        return array_values($inboxes);
    }

    public static function findGrantedReply(MessageParticipant $reader, string $inboxId, string $messageId): self|null
    {
        return self::query()->inInbox($inboxId)->grantedUnansweredBy($reader)->whereKey($messageId)->first();
    }

    /**
     * @return list<self>
     */
    public static function findGrantedReplyPage(
        MessageParticipant $reader,
        ReplyRecoveryCursor|null $after,
        int $limit,
    ): array {
        return array_values(self::query()->grantedUnansweredBy($reader)->replyPage($after)->limit($limit)->get()->all());
    }

    /**
     * @return Collection<int, self>
     */
    public static function findUnreadIn(string $inboxId, MessageParticipant $reader, int $limit): Collection
    {
        return self::query()->inInbox($inboxId)->unreadBy($reader)->limit($limit)->get();
    }

    public static function countUnreadIn(string $inboxId, MessageParticipant $reader): int
    {
        return self::query()->inInbox($inboxId)->unreadBy($reader)->count();
    }

    /**
     * @param  list<string>  $ids
     * @return Collection<int, self>
     */
    public static function findLockedUnreadPage(string $inboxId, MessageParticipant $reader, array $ids): Collection
    {
        return self::query()->inInbox($inboxId)->unreadBy($reader)->whereKey($ids)
            ->reorder('id')->lockForUpdate()->get();
    }

    /**
     * @return Collection<int, self>
     */
    public static function findAwaitingFor(
        MessageParticipant $reader,
        string $turnId,
        int $limit,
    ): Collection {
        return self::query()->unreadBy($reader)->awaitingDelivery()
            ->ofTurnOrigins($reader, $turnId)->limit($limit)->lockForUpdate()->get();
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofTurnOrigins(Builder $query, MessageParticipant $reader, string $turnId): void
    {
        $prefix = 'attention:'.AttentionOrigin::MESSAGE.':';
        $suffix = ":{$reader->participantType()}:{$reader->participantId()}";

        $query->whereExists(function ($origins) use ($turnId, $prefix, $suffix): void {
            $origins->select('id')->from('turn_origin_receipts')->where('turn_id', $turnId)->whereRaw(
                "origin_key = encode(sha256(convert_to(concat(?::text, messages.id, ?::text), 'UTF8')), 'hex')",
                [$prefix, $suffix],
            );
        });
    }

    /**
     * Messages neither delivered to their agent nor given up on yet.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function awaitingDelivery(Builder $query): void
    {
        $query->whereNull('delivered_at')->whereNull('delivery_failed_at');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inIdOrder(Builder $query): void
    {
        $query->orderBy('id');
    }

    /**
     * The messages that wake their readers, leaving out reactions.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function wakingReaders(Builder $query): void
    {
        $query->where('purpose', MessagePurpose::Message);
    }

    /**
     * Messages the reader has not read, sent by others into its inboxes since it joined them, in number order.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function unreadBy(Builder $query, MessageParticipant $reader): void
    {
        $query->sinceJoinedBy($reader)
            ->wakingReaders()
            ->whereNotSender($reader)
            ->whereNotReadBy($reader)
            ->orderBy('inbox_id')
            ->orderBy('number');
    }

    /**
     * Messages the reader read and has not answered, sent by others into inboxes it is still attached to.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function unansweredBy(Builder $query, MessageParticipant $reader): void
    {
        $query->sinceJoinedBy($reader)
            ->whereNotSender($reader)
            ->whereReadBy($reader)
            ->whereNotRepliedBy($reader)
            ->orderBy('inbox_id')
            ->orderBy('number');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function grantedUnansweredBy(Builder $query, MessageParticipant $reader): void
    {
        $actor = ActorReference::fromStored($reader->participantType(), $reader->participantId());
        $grant = MessageHandling::query()->ofReader($actor)->messageIds();
        $query->unansweredBy($reader)->whereIn('messages.id', $grant);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function unreadInboxPage(Builder $query, string|null $after): void
    {
        $query->reorder('inbox_id')->groupBy('inbox_id');

        if ($after !== null) {
            $query->where('inbox_id', '>', $after);
        }
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function replyPage(Builder $query, ReplyRecoveryCursor|null $after): void
    {
        $columns = [
            'inbox_id',
            'number',
            'id',
        ];

        $query->reorder('inbox_id')->orderBy('number')->orderBy('id');

        if ($after !== null) {
            $query->whereRowValues($columns, '>', [$after->inboxId, $after->number, $after->messageId]);
        }
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inNumberOrder(Builder $query): void
    {
        $query->orderBy('number');
    }

    /**
     * Messages stored in one inbox.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inInbox(Builder $query, string $inboxId): void
    {
        $query->where('inbox_id', $inboxId);
    }

    /**
     * Messages of every inbox the actor is attached to now, its whole history included.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inInboxesOf(Builder $query, ActorReference $actor): void
    {
        $query->whereHas('inbox.members', fn (Builder $member) => $member->active()->ofActor($actor));
    }

    /**
     * The messages that answer any of these.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $ids
     */
    #[Scope]
    protected function replying(Builder $query, array $ids): void
    {
        $query->whereIn('target_message_id', $ids);
    }

    /**
     * Messages stored in any of the inboxes.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $ids
     */
    #[Scope]
    protected function inInboxes(Builder $query, array $ids): void
    {
        $query->whereIn('inbox_id', $ids);
    }

    /**
     * @param  Builder<self>  $query
     * @param Builder<*> $inboxes
     */
    #[Scope]
    protected function inInboxQuery(Builder $query, Builder $inboxes): void
    {
        $query->whereIn('inbox_id', $inboxes);
    }

    /**
     * @param  Builder<self>  $query
     * @param Builder<*> $inboxes
     */
    #[Scope]
    protected function withoutInboxQuery(Builder $query, Builder $inboxes): void
    {
        $query->whereNotIn('inbox_id', $inboxes);
    }

    /**
     * Messages stored in an inbox the participant is attached to now, sent at or after it joined.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function sinceJoinedBy(Builder $query, MessageParticipant $participant): void
    {
        $query->whereHas('inbox.members', fn (Builder $member) => $member
            ->active()
            ->ofParticipant($participant)
            ->whereColumn('inbox_members.joined_at', '<=', 'messages.created_at'));
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function whereSender(Builder $query, MessageParticipant $sender): void
    {
        $query->where('sender_type', $sender->participantType())->where('sender_id', $sender->participantId());
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function whereNotSender(Builder $query, MessageParticipant $sender): void
    {
        $query->whereNot(fn (Builder $sent) => $sent->whereSender($sender));
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function whereReadBy(Builder $query, MessageParticipant $reader): void
    {
        $query->whereHas('reads', fn (Builder $read) => $read->ofReader($reader));
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function whereNotReadBy(Builder $query, MessageParticipant $reader): void
    {
        $query->whereDoesntHave('reads', fn (Builder $read) => $read->ofReader($reader));
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function whereNotRepliedBy(Builder $query, MessageParticipant $sender): void
    {
        $query->whereDoesntHave('replies', fn (Builder $reply) => $reply->whereSender($sender));
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function repliedToBy(Builder $query, MessageParticipant $sender): void
    {
        $query->whereHas('replies', fn (Builder $reply) => $reply->whereSender($sender));
    }

    /**
     * The rows of the given number.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withNumber(Builder $query, int $number): void
    {
        $query->where('number', $number);
    }

    /**
     * The messages of the inbox the reader saw from when it joined, highest number first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function historyOf(Builder $query, MessageParticipant $reader, string $inboxId): void
    {
        $query->inInbox($inboxId)->sinceJoinedBy($reader)->newestNumberFirst();
    }

    /**
     * The rows numbered below the number in their inbox.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function numberedBelow(Builder $query, int $number): void
    {
        $query->where('number', '<', $number);
    }

    /**
     * The messages sent from the start of the window up to its end.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function sentBetween(Builder $query, CarbonImmutable $from, CarbonImmutable $until): void
    {
        $query->where('created_at', '>=', $from)->where('created_at', '<', $until);
    }

    /**
     * The rows from the highest number in their inbox down.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestNumberFirst(Builder $query): void
    {
        $query->orderByDesc('number');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function countUnreadPerInbox(Builder $query): void
    {
        $query->reorder()->groupBy('inbox_id')->selectRaw('inbox_id, count(*) as unread_count');
    }

    /**
     * The driver the agent's running session is on, for its message to keep; a user writes on none.
     */
    private static function driverKeyOf(ActorReference $from): string|null
    {
        if (! $from->isAgent()) {
            return null;
        }

        return AgentSession::findLiveOf($from->id)?->driver_key;
    }
}
