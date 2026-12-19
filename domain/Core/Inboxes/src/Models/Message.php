<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Attributes\SequenceNumber;
use App\Engine\Domains\ChildModel;
use App\Engine\Domains\Concerns\HasChronologicalOrder;
use App\Engine\Domains\Contracts\ApiRecordProvider;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\Option;
use App\Engine\Sessions\Models\DriverRunHookCall;
use Carbon\CarbonInterface;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Data\MessageReactionData;
use Domain\Core\Inboxes\Data\UpdateMessageData;
use Domain\Core\Inboxes\Dto\TurnPresentation;
use Domain\Core\Inboxes\Dto\TurnReply;
use Domain\Core\Inboxes\Enums\Reaction;
use Domain\Core\Inboxes\Events\MessageCreated;
use Domain\Core\Inboxes\Events\MessageDeleted;
use Domain\Core\Inboxes\Events\MessageReactionAdded;
use Domain\Core\Inboxes\Events\MessageReactionRemoved;
use Domain\Core\Inboxes\Events\MessageRead;
use Domain\Core\Inboxes\Events\MessageReaderRemoved;
use Domain\Core\Inboxes\Events\MessageUpdated;
use Domain\Core\Inboxes\Models\Concerns\Api\MessageRelationApi;
use Domain\Core\Inboxes\Models\Concerns\BelongsToInbox;
use Domain\Core\Inboxes\Resources\MessageResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;
use Override;

/**
 * A message written in an inbox, numbered within it.
 *
 * @implements ApiRecordProvider<MessageResource>
 *
 * @property string $id
 * @property string $inbox_id
 * @property string $actor_id
 * @property int $number
 * @property string $body
 * @property ClearableOption<string> $replies_to_message_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property ClearableOption<string> $turn_id
 * @property ClearableOption<string> $closing_hook_id
 * @property-read DriverRunHookCall|null $closingHook
 * @property-read Collection<int, InboxMember> $inboxMembers
 * @property-read int|null $inbox_members_count
 * @property-read Collection<int, MessageReaction> $reactions
 * @property-read int|null $reactions_count
 * @property-read Collection<int, MessageReader> $readers
 * @property-read int|null $readers_count
 * @property-read Collection<int, MessageReceipt> $receipts
 * @property-read int|null $receipts_count
 * @property-read Collection<int, Message> $replies
 * @property-read int|null $replies_count
 * @property-read Message|null $repliesToMessage
 * @property-read Inbox $root
 * @property-read Collection<int, Upload> $uploads
 * @property-read int|null $uploads_count
 * @property-read int $replies_by_others_count
 * @property-read int $awaited_readers_count
 *
 * @method static \App\Engine\Domains\ModelQuery<static> firstUpTo(int $limit)
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forTurn(string $turnId)
 * @method static \App\Engine\Domains\ModelQuery<static> inInbox(string $inboxId)
 * @method static \App\Engine\Domains\ModelQuery<static> inInboxOf(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> lastUpTo(int $limit)
 * @method static \App\Engine\Domains\ModelQuery<static> nearestAfter(\App\Engine\Domains\ChronologicalPosition $after, int $limit)
 * @method static \App\Engine\Domains\ModelQuery<static> nearestBefore(\App\Engine\Domains\ChronologicalPosition $before, int $limit)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> numbered(int $number)
 * @method static \App\Engine\Domains\ModelQuery<static> numberedAbove(int $number)
 * @method static \App\Engine\Domains\ModelQuery<static> oldestFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> readBy(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> replying()
 * @method static \App\Engine\Domains\ModelQuery<static> unansweredShownIn(\App\Engine\Actors\Contracts\Actor $actor, \Domain\Core\Inboxes\Dto\TurnPresentation $presentation)
 * @method static \App\Engine\Domains\ModelQuery<static> unreadBy(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> unreadFirstFor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> withDelivery(\App\Engine\Actors\Contracts\Actor $viewer)
 * @method static \App\Engine\Domains\ModelQuery<static> writtenAfter(\App\Engine\Domains\ChronologicalPosition $after)
 * @method static \App\Engine\Domains\ModelQuery<static> writtenBefore(\App\Engine\Domains\ChronologicalPosition $before)
 * @method static \App\Engine\Domains\ModelQuery<static> writtenByOthersThan(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> writtenSince(\Carbon\CarbonInterface $since)
 * @method static \App\Engine\Domains\ModelQuery<static> writtenSinceJoinedBy(\App\Engine\Actors\Contracts\Actor $actor)
 *
 * @mixin \Eloquent
 */
#[Table('messages')]
#[SequenceNumber('number')]
final class Message extends ChildModel implements ApiRecordProvider
{
    use BelongsToInbox;
    use BelongsToOneActor;
    use HasChronologicalOrder;
    use MessageRelationApi;

    /**
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'replies_to_message_id' => ClearableOption::class,
            'turn_id' => ClearableOption::class,
            'closing_hook_id' => ClearableOption::class,
            'replies_by_others_count' => 'integer',
            'awaited_readers_count' => 'integer',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new message in the inbox, replying to a message of it or not; the inbox attaches its uploads and answers the
     * message it replies to.
     *
     * @param  Inbox  $inbox
     * @param  Actor  $actor
     * @param  Option<Message>  $repliesTo
     * @param  Option<TurnReply>  $turn  the turn the message ends; none for a message written on its own
     * @param  CreateMessageData  $data
     * @return self
     */
    public static function create(
        Inbox $inbox,
        Actor $actor,
        Option $repliesTo,
        Option $turn,
        CreateMessageData $data,
    ): self {
        $message = new self();

        $message->setActor($actor);

        $message->setInbox($inbox);
        $message->setRepliesToMessage($repliesTo);
        $message->setClosingHook($turn->flatMap(self::closingHookOf(...)));

        $message->fillFromData($data);

        $message->turn_id = $turn->map(self::turnIdOf(...));

        $message->save();

        $deliberateTarget = $repliesTo->filter(static fn (): bool => $turn->isEmpty());
        $writerId = $actor->getKey();
        $deliberateTargetId = $deliberateTarget->map(self::idOf(...));

        $message->raise(new MessageCreated(
            $inbox->id,
            $message->id,
            $message->number,
            $writerId,
            $deliberateTargetId,
            $message->turn_id,
        ));

        return $message;
    }

    // ----------[ Mutations ]----------

    /**
     * Changes the message body.
     */
    public function updateWith(UpdateMessageData $data): void
    {
        $this->fillFromData($data);
        $this->save();
        $this->raise(new MessageUpdated($this->inbox_id, $this->id));
    }

    /**
     * Removes the message; its readers and uploads go with it through their cascading keys.
     */
    #[Override]
    public function delete(): bool
    {
        $inboxId = $this->inbox_id;
        $messageId = $this->id;
        $deleted = (bool) parent::delete();

        $this->raise(new MessageDeleted($inboxId, $messageId));

        return $deleted;
    }

    /**
     * Records that the actor opened the message; nothing for an actor who read it already.
     */
    public function read(Actor $actor): void
    {
        $this->receiptOf($actor);

        if ($this->isReadBy($actor)) {
            return;
        }

        $this->createReader($actor);

        $this->raise(new MessageRead($this->inbox_id, $this->id, $actor->getKey()));
    }

    /**
     * Records that the actor opened messages it had not read, each with a reader and a receipt, written at once; a
     * receipt that is there already stays.
     *
     * @param  Collection<int, self>  $messages
     * @param  Actor  $actor
     */
    public static function readAll(Collection $messages, Actor $actor): void
    {
        $readers = [];
        $receipts = [];

        foreach ($messages as $message) {
            $reader = [
                'message_id' => $message->id,
                'actor_id' => $actor->getKey(),
            ];

            $readers[] = $reader;

            $receipts[] = [
                ...$reader,
                'first_read_at' => Date::now(),
            ];

            $message->raise(new MessageRead($message->inbox_id, $message->id, $actor->getKey()));
        }

        new MessageReader()->newQuery()->fillAndInsert($readers);

        new MessageReceipt()->newQuery()->fillAndInsertOrIgnore($receipts);
    }

    /**
     * Makes the message unread again for the actor, when the actor read it.
     */
    public function removeReader(Actor $actor): void
    {
        if (! $this->isReadBy($actor)) {
            return;
        }

        $this->readingsBy($actor)->delete();

        $this->raise(new MessageReaderRemoved($this->inbox_id, $this->id, $actor->getKey()));
    }

    /**
     * Gives the message the actor's reaction; a reaction the actor already gave stays as it is.
     */
    public function addReaction(Actor $actor, MessageReactionData $data): void
    {
        if ($this->hasReactionFrom($actor, $data->reaction)) {
            return;
        }

        $this->createReaction($actor, $data);

        if (! $this->isWrittenBy($actor)) {
            $this->receiptOf($actor)->acknowledge();
        }

        $this->raise(new MessageReactionAdded($this->inbox_id, $this->id, $actor->getKey(), $data->reaction));
    }

    /**
     * Takes the actor's reaction from the message; a reaction the actor never gave changes nothing.
     */
    public function removeReaction(Actor $actor, MessageReactionData $data): void
    {
        $removed = $this->reactionsFrom($actor, $data->reaction)->delete();

        if ($removed > 0) {
            $this->raise(new MessageReactionRemoved($this->inbox_id, $this->id, $actor->getKey(), $data->reaction));
        }
    }

    /**
     * The actor's receipt of the message, made when the actor first reads it.
     */
    public function receiptOf(Actor $actor): MessageReceipt
    {
        return $this->firstReceiptsOf($actor)->getOrCall(fn (): MessageReceipt => $this->createReceipt($actor));
    }

    // ----------[ Relations ]----------

    /**
     * The reactions actors gave the message.
     *
     * @return HasMany<MessageReaction, $this>
     */
    public function reactions(): HasMany
    {
        return $this->hasMany(MessageReaction::class);
    }

    /**
     * The reaction of this sort the actor gave the message; nothing when the actor gave none.
     *
     * @param  Actor  $actor
     * @param  Reaction  $reaction
     * @return HasMany<MessageReaction, $this>
     */
    public function reactionsFrom(Actor $actor, Reaction $reaction): HasMany
    {
        return $this->reactions()->forActorAndReaction($actor, $reaction);
    }

    /**
     * @return BelongsTo<Inbox, $this>
     */
    #[Override]
    public function root(): BelongsTo
    {
        return $this->belongsTo(Inbox::class, 'inbox_id');
    }

    /**
     * The message's readers.
     *
     * @return HasMany<MessageReader, $this>
     */
    public function readers(): HasMany
    {
        return $this->hasMany(MessageReader::class);
    }

    /**
     * The readings of the message by the actor; nothing for an actor who has not read it.
     *
     * @param  Actor  $actor
     * @return HasMany<MessageReader, $this>
     */
    public function readingsBy(Actor $actor): HasMany
    {
        return $this->readers()->forActor($actor);
    }

    /**
     * @return HasMany<MessageReceipt, $this>
     */
    public function receipts(): HasMany
    {
        return $this->hasMany(MessageReceipt::class);
    }

    /**
     * The replies to this message.
     *
     * @return HasMany<Message, $this>
     */
    public function replies(): HasMany
    {
        return $this->hasMany(self::class, 'replies_to_message_id');
    }

    /**
     * The members of the message's inbox, its writer among them.
     *
     * @return HasMany<InboxMember, $this>
     */
    public function inboxMembers(): HasMany
    {
        return $this->hasMany(InboxMember::class, 'inbox_id', 'inbox_id');
    }

    /**
     * The replies the actor wrote to this message.
     *
     * @param  Actor  $actor
     * @return HasMany<Message, $this>
     */
    public function repliesBy(Actor $actor): HasMany
    {
        return $this->replies()->forActor($actor);
    }

    /**
     * @param  Actor  $actor
     * @return HasMany<MessageReceipt, $this>
     */
    public function receiptsOf(Actor $actor): HasMany
    {
        return $this->receipts()->forActor($actor);
    }

    /**
     * The actor's receipts of the message that say the turn was shown it last.
     *
     * @param  Actor  $actor
     * @param  TurnPresentation  $presentation
     * @return HasMany<MessageReceipt, $this>
     */
    public function receiptsShownIn(Actor $actor, TurnPresentation $presentation): HasMany
    {
        return $this->receiptsOf($actor)->lastShownIn($presentation);
    }

    /**
     * The message's uploads.
     *
     * @return HasMany<Upload, $this>
     */
    public function uploads(): HasMany
    {
        return $this->hasMany(Upload::class);
    }

    /**
     * The replies to message of the message.
     *
     * @return BelongsTo<Message, $this>
     */
    public function repliesToMessage(): BelongsTo
    {
        return $this->belongsTo(Message::class);
    }

    /**
     * The hook call that closed the turn the message ends, when one did.
     *
     * @return BelongsTo<DriverRunHookCall, $this>
     */
    public function closingHook(): BelongsTo
    {
        return $this->belongsTo(DriverRunHookCall::class, 'closing_hook_id');
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the actor gave the message the reaction.
     */
    public function hasReactionFrom(Actor $actor, Reaction $reaction): bool
    {
        return $this->hasReactionsFrom($actor, $reaction);
    }

    /**
     * Whether the actor wrote the message.
     */
    public function isWrittenBy(Actor $actor): bool
    {
        return $this->actor_id === $actor->getKey();
    }

    /**
     * Whether the actor has read the message.
     */
    public function isReadBy(Actor $actor): bool
    {
        return $this->hasReadingsBy($actor);
    }

    // ----------[ Getters ]----------

    /**
     * The id of the message this one replies to, as a list of none or one.
     *
     * @return list<string>
     */
    public function repliedMessageIds(): array
    {
        return [...$this->replies_to_message_id];
    }

    /**
     * The message this one replies to; none when it replies to none.
     *
     * @return Option<self>
     */
    public function repliedMessage(): Option
    {
        return $this->replies_to_message_id->map($this->root->getMessage(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): MessageResource
    {
        return MessageResource::from($this);
    }

    // ----------[ Internals ]----------

    /**
     * The turn the reply ends.
     */
    private static function turnIdOf(TurnReply $turn): string
    {
        return $turn->turnId;
    }

    /**
     * The hook call that closed the turn, when one did.
     *
     * @param  TurnReply  $turn
     * @return Option<DriverRunHookCall>
     */
    private static function closingHookOf(TurnReply $turn): Option
    {
        return $turn->closingHook;
    }

    /**
     * The id of the message.
     */
    private static function idOf(self $message): string
    {
        return $message->id;
    }

    /**
     * Keeps the replies others than the viewer wrote.
     *
     * @param  Builder<self>  $replies
     * @param  Actor  $viewer
     * @return Builder<self>
     */
    private static function writtenByOthers(Builder $replies, Actor $viewer): Builder
    {
        return $replies->writtenByOthersThan($viewer);
    }

    /**
     * Keeps the members, apart from the writer and the viewer, who have not read the message.
     *
     * @param  Builder<InboxMember>  $members
     * @param  Actor  $viewer
     * @return Builder<InboxMember>
     */
    private static function withoutReading(Builder $members, Actor $viewer): Builder
    {
        return $members->notReadersFor($viewer);
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the messages to those that answer another message.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function replying(Builder $query): void
    {
        $query->whereNotNull('replies_to_message_id');
    }

    /**
     * Orders the messages the actor has not read yet before the others, the oldest of them first.
     *
     * @param  Builder<self>  $query
     * @param  Actor  $actor
     */
    #[Scope]
    protected function unreadFirstFor(Builder $query, Actor $actor): void
    {
        $actorId = $actor->getKey();

        $readings = $query->getQuery()->newQuery()->from('message_readers')
            ->whereColumn('message_readers.message_id', 'unread.id')
            ->where('message_readers.actor_id', $actorId);

        $unreadTimes = $query->getQuery()->newQuery()->from('messages as unread')->select('unread.created_at')
            ->whereColumn('unread.id', 'messages.id')
            ->where('unread.actor_id', '!=', $actorId)
            ->whereNotExists($readings);

        $query->orderBy($unreadTimes);
    }

    /**
     * Keeps the messages written after the time.
     *
     * @param  Builder<self>  $query
     * @param  CarbonInterface  $since
     */
    #[Scope]
    protected function writtenSince(Builder $query, CarbonInterface $since): void
    {
        $query->where($this->qualifyColumn('created_at'), '>', $since);
    }

    /**
     * Keeps the messages the actor wrote or has read.
     *
     * @param  Builder<self>  $query
     * @param  Actor  $actor
     */
    #[Scope]
    protected function readBy(Builder $query, Actor $actor): void
    {
        $query->whereNot(static fn (Builder $messages) => $messages->unreadBy($actor));
    }

    /**
     * Limits the query to the message of this number in its inbox.
     *
     * @param  Builder<self>  $query
     * @param  int  $number
     */
    #[Scope]
    protected function numbered(Builder $query, int $number): void
    {
        $query->where('number', $number);
    }

    /**
     * Limits the query to the message the actor wrote as the reply that ended the turn.
     *
     * @param  Builder<self>  $query
     * @param  string  $turnId
     */
    #[Scope]
    protected function forTurn(Builder $query, string $turnId): void
    {
        $query->where('turn_id', $turnId);
    }

    /**
     * Limits the query to the messages last shown to the actor in the run's turn that it has not answered.
     *
     * @param  Builder<self>  $query
     * @param  Actor  $actor
     * @param  TurnPresentation  $presentation
     */
    #[Scope]
    protected function unansweredShownIn(Builder $query, Actor $actor, TurnPresentation $presentation): void
    {
        $query->whereHas(
            'receipts',
            static fn (Builder $receipts) => $receipts->forActor($actor)->unansweredShownIn($presentation),
        );
    }

    /**
     * Limits the query to the messages other actors wrote.
     *
     * @param  Builder<self>  $query
     * @param  Actor  $actor
     */
    #[Scope]
    protected function writtenByOthersThan(Builder $query, Actor $actor): void
    {
        $query->whereNot('actor_id', $actor->getKey());
    }

    /**
     * Adds to each message how far it came to the others: how many replies another actor than the viewer wrote, as
     * replies_by_others_count, and how many members other than its writer and the viewer have not read it, as awaited_readers_count.
     *
     * @param  Builder<self>  $query
     * @param  Actor  $viewer
     */
    #[Scope]
    protected function withDelivery(Builder $query, Actor $viewer): void
    {
        $query->withCount([
            'replies as replies_by_others_count' => self::writtenByOthers(?, $viewer),
            'inboxMembers as awaited_readers_count' => self::withoutReading(?, $viewer),
        ]);
    }

    /**
     * Orders the messages newest number first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestFirst(Builder $query): void
    {
        $query->orderByDesc('number');
    }

    /**
     * Orders the messages oldest number first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function oldestFirst(Builder $query): void
    {
        $query->orderBy('number');
    }

    /**
     * Keeps the messages numbered above the number.
     *
     * @param  Builder<self>  $query
     * @param  int  $number
     */
    #[Scope]
    protected function numberedAbove(Builder $query, int $number): void
    {
        $query->where('number', '>', $number);
    }

    /**
     * Keeps the messages written in an inbox since the actor joined it.
     *
     * @param  Builder<self>  $query
     * @param  Actor  $actor
     */
    #[Scope]
    protected function writtenSinceJoinedBy(Builder $query, Actor $actor): void
    {
        $memberships = $query->getQuery()->getConnection()->table('inbox_members')
            ->whereColumn('inbox_members.inbox_id', 'messages.inbox_id')
            ->where('inbox_members.actor_id', $actor->getKey())
            ->whereColumn('inbox_members.created_at', '<=', 'messages.created_at');

        $query->whereExists($memberships);
    }

    /**
     * Limits the query to the messages another actor wrote that the actor has not read.
     *
     * @param  Builder<self>  $query
     * @param  Actor  $actor
     */
    #[Scope]
    protected function unreadBy(Builder $query, Actor $actor): void
    {
        $actorId = $actor->getKey();

        $query->where('actor_id', '!=', $actorId)
            ->whereDoesntHave('readers', static fn (Builder $readers) => $readers->where('actor_id', $actorId));
    }
}
