<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Models;

use App\Casts\OptionCast;
use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ChildModel;
use App\Engine\Domains\Concerns\HasChronologicalOrder;
use App\Engine\Domains\NumberAllocator;
use Carbon\CarbonInterface;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Data\MessageReactionData;
use Domain\Core\Inboxes\Data\UpdateMessageData;
use Domain\Core\Inboxes\Enums\Reaction;
use Domain\Core\Inboxes\Events\MessageCreated;
use Domain\Core\Inboxes\Events\MessageDeleted;
use Domain\Core\Inboxes\Events\MessageReactionAdded;
use Domain\Core\Inboxes\Events\MessageReactionRemoved;
use Domain\Core\Inboxes\Events\MessageRead;
use Domain\Core\Inboxes\Events\MessageReaderRemoved;
use Domain\Core\Inboxes\Events\MessageUpdated;
use Domain\Core\Inboxes\Exceptions\MessageRefused;
use Domain\Core\Inboxes\Models\Concerns\Api\MessageRelationApi;
use Domain\Core\Inboxes\Resources\MessageResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Override;
use PhpOption\Option;

/**
 * A message written in an inbox, numbered within it.
 *
 * @property string $id
 * @property string $inbox_id
 * @property string $actor_id
 * @property int $number
 * @property string $body
 * @property Option<string> $replies_to_message_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, MessageReaction> $reactions
 * @property-read int|null $reactions_count
 * @property-read Collection<int, MessageReader> $readers
 * @property-read int|null $readers_count
 * @property-read Inbox $root
 * @property-read Collection<int, Upload> $uploads
 * @property-read int|null $uploads_count
 *
 * @method static \App\Engine\Domains\ModelQuery<static> firstUpTo(int $limit)
 * @method static \App\Engine\Domains\ModelQuery<static> lastUpTo(int $limit)
 * @method static \App\Engine\Domains\ModelQuery<static> nearestAfter(\App\Engine\Domains\ChronologicalPosition $after, int $limit)
 * @method static \App\Engine\Domains\ModelQuery<static> nearestBefore(\App\Engine\Domains\ChronologicalPosition $before, int $limit)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> ofActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> ofActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> oldestFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> readBy(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> replying()
 * @method static \App\Engine\Domains\ModelQuery<static> replyingTo(list<string> $ids)
 * @method static \App\Engine\Domains\ModelQuery<static> unreadBy(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> unreadByOthersThan(\App\Engine\Actors\Contracts\Actor $viewer)
 * @method static \App\Engine\Domains\ModelQuery<static> unreadFirstFor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> writtenByOthersThan(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> writtenFrom(\Carbon\CarbonInterface $from)
 * @method static \App\Engine\Domains\ModelQuery<static> writtenSince(\Carbon\CarbonInterface $since)
 * @method static \App\Engine\Domains\ModelQuery<static> writtenSinceJoinedBy(\App\Engine\Actors\Contracts\Actor $actor)
 *
 * @mixin \Eloquent
 */
#[Table('messages')]
final class Message extends ChildModel
{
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
            'replies_to_message_id' => OptionCast::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new message by a member of the inbox, replying to a message of it or not, with uploads of the inbox attached.
     *
     * @param  Inbox  $inbox
     * @param  Actor  $actor
     * @param  Option<Message>  $repliesTo
     * @param  list<Upload>  $uploads
     * @param  CreateMessageData  $data
     * @return self
     */
    public static function create(
        Inbox $inbox,
        Actor $actor,
        Option $repliesTo,
        array $uploads,
        CreateMessageData $data,
    ): self {
        $inbox->assertMember($actor);

        $message = new self();

        $message->fillFromData($data);

        $message->inbox_id = $inbox->id;
        $message->actor_id = $actor->getKey();
        $message->number = NumberAllocator::nextAmong($inbox->messages());
        $message->replies_to_message_id = $repliesTo->map(self::idOf(...));

        $message->save();

        foreach ($uploads as $upload) {
            $upload->attachTo($message);
        }

        $message->raise(new MessageCreated($inbox->id, $message->id, $message->number, $actor->getKey()));

        return $message;
    }

    // ----------[ Mutations ]----------

    /**
     * Changes the message body; only its writer may.
     */
    public function updateWith(Actor $actor, UpdateMessageData $data): void
    {
        $this->assertWriter($actor);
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
        if ($this->isReadBy($actor)) {
            return;
        }

        $this->createReader($actor);

        $this->raise(new MessageRead($this->inbox_id, $this->id, $actor->getKey()));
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
     * Adds the actor's reaction, or removes it when the actor gave it before.
     */
    public function toggleReaction(Actor $actor, MessageReactionData $data): void
    {
        if ($this->hasReactionFrom($actor, $data->reaction)) {
            $this->removeReaction($actor, $data);

            return;
        }

        $this->addReaction($actor, $data);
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
        return array_values([...$this->replies_to_message_id]);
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
        return $this->reactions()->ofActorAndReaction($actor, $reaction);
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
        return $this->readers()->ofActor($actor);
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

    // ----------[ Asserts ]----------

    /**
     * Fails unless the actor wrote the message.
     */
    private function assertWriter(Actor $actor): void
    {
        if ($this->isDifferentActor($actor)) {
            throw MessageRefused::notWriter($this->id, $actor->getKey());
        }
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
     * Keeps the messages written at the time or later; the time of a row is kept to the second, so a message written in
     * the second its reader joined counts.
     *
     * @param  Builder<self>  $query
     * @param  CarbonInterface  $from
     */
    #[Scope]
    protected function writtenFrom(Builder $query, CarbonInterface $from): void
    {
        $query->where($this->qualifyColumn('created_at'), '>=', $from);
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
     * Limits the query to the replies to these messages.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $ids
     */
    #[Scope]
    protected function replyingTo(Builder $query, array $ids): void
    {
        $query->whereIn('replies_to_message_id', $ids);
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
     * Limits the query to the messages some member has not read, apart from whoever wrote it and the viewer.
     *
     * @param  Builder<self>  $query
     * @param  Actor  $viewer
     */
    #[Scope]
    protected function unreadByOthersThan(Builder $query, Actor $viewer): void
    {
        $database = $query->getQuery()->getConnection();

        $readings = $database->table('message_readers')
            ->whereColumn('message_readers.message_id', 'messages.id')
            ->whereColumn('message_readers.actor_id', 'inbox_members.actor_id');

        $members = $database->table('inbox_members')
            ->whereColumn('inbox_members.inbox_id', 'messages.inbox_id')
            ->whereColumn('inbox_members.actor_id', '!=', 'messages.actor_id')
            ->where('inbox_members.actor_id', '!=', $viewer->getKey())
            ->whereNotExists($readings);

        $query->whereExists($members);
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

    /**
     * Whether the actor is not the one who wrote it.
     */
    private function isDifferentActor(Actor $actor): bool
    {
        return $this->actor_id !== $actor->getKey();
    }

    /**
     * The id of the message.
     */
    private static function idOf(self $message): string
    {
        return $message->id;
    }
}
