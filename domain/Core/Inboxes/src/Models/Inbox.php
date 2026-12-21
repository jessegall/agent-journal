<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Domains\Contracts\ApiRecordProvider;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\RootModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Search\Attributes\Searchable;
use App\Engine\Search\Contracts\PrivateRecord;
use App\Engine\Search\Contracts\SearchableRecord;
use App\Engine\Search\SearchHit;
use App\Engine\Sessions\Models\DriverRun;
use App\Http\Data\ListPageItemData;
use App\Http\Data\RecordActionsData;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ActionableRecord;
use App\Http\Pages\Contracts\ListedRecord;
use App\Http\Pages\Contracts\ReadableRecord;
use Carbon\CarbonInterface;
use Domain\Core\Inboxes\Attributes\Mentionable;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Data\CreateUploadData;
use Domain\Core\Inboxes\Data\InboxActionsData;
use Domain\Core\Inboxes\Data\InboxListItemData;
use Domain\Core\Inboxes\Data\InboxReaderData;
use Domain\Core\Inboxes\Data\RenameInboxData;
use Domain\Core\Inboxes\Enums\ColumnMatch;
use Domain\Core\Inboxes\Enums\InboxAccess;
use Domain\Core\Inboxes\Events\InboxArchived;
use Domain\Core\Inboxes\Events\InboxCreated;
use Domain\Core\Inboxes\Events\InboxDeleted;
use Domain\Core\Inboxes\Events\InboxEvent;
use Domain\Core\Inboxes\Events\InboxMemberAdded;
use Domain\Core\Inboxes\Events\InboxMemberRemoved;
use Domain\Core\Inboxes\Events\InboxMemberUpdated;
use Domain\Core\Inboxes\Events\InboxRenamed;
use Domain\Core\Inboxes\Events\InboxUnarchived;
use Domain\Core\Inboxes\Events\TaggedReplyDropped;
use Domain\Core\Inboxes\Events\TurnReplyWritten;
use Domain\Core\Inboxes\Exceptions\InboxRefused;
use Domain\Core\Inboxes\Models\Concerns\Api\InboxRelationApi;
use Domain\Core\Inboxes\Resources\InboxResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Carbon;
use Override;

/**
 * A place its members write messages in: the root of the Inboxes domain.
 *
 * @implements ApiRecordProvider<InboxResource>
 *
 * @property string $id
 * @property string $label
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property bool $is_archived
 * @property-read Collection<int, InboxMember> $members
 * @property-read int|null $members_count
 * @property-read Collection<int, Message> $messages
 * @property-read int|null $messages_count
 * @property-read Collection<int, Message> $newestMessages
 * @property-read int|null $newest_messages_count
 * @property-read Collection<int, MessageReaction> $reactions
 * @property-read int|null $reactions_count
 * @property-read Collection<int, Upload> $uploads
 * @property-read int|null $uploads_count
 * @property-read int $unread_count
 * @property-read float $tab_position
 * @property-read int $pinned_count
 * @property-read int $favorite_count
 *
 * @method static \App\Engine\Domains\ModelQuery<static> archived()
 * @method static \App\Engine\Domains\ModelQuery<static> containingWords(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> favoriteOf(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> favoritesFirst(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> holdingUploads()
 * @method static \App\Engine\Domains\ModelQuery<static> holdingWordsIn(list<string> $attributes, string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> lastOpenedFirst(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> namedFirst(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> notArchived()
 * @method static \App\Engine\Domains\ModelQuery<static> onlyBetween(\App\Engine\Actors\Contracts\Actor $actor, \App\Engine\Actors\Contracts\Actor $other)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> shownTo(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> withFavorite(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> withMember(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> withPinned(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> withTabPosition(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> withUnreadCount(\App\Engine\Actors\Contracts\Actor $actor)
 *
 * @mixin \Eloquent
 */
#[Table('inboxes')]
#[ReloadSignal(InboxEvent::class)]
#[Searchable('label', 'messages.body', 'uploads.name')]
#[Mentionable(['chat', 'inbox', 'conversation'], ['label' => ColumnMatch::CloseText])]
final class Inbox extends RootModel implements ActionableRecord, ApiRecordProvider, ListedRecord, PrivateRecord, ReadableRecord, SearchableRecord
{
    use InboxRelationApi;
    use MatchesWords;

    /**
     * The words column.
     */
    protected const string WORDS_COLUMN = 'label';

    protected $attributes = ['is_archived' => false];

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'is_archived' => 'boolean',
            'unread_count' => 'integer',
            'tab_position' => 'float',
            'pinned_count' => 'integer',
            'favorite_count' => 'integer',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new inbox with no members yet.
     */
    public static function create(CreateInboxData $data): self
    {
        $inbox = new self();

        $inbox->fillFromData($data);
        $inbox->save();
        $inbox->raise(new InboxCreated($inbox->id));

        return $inbox;
    }

    // ----------[ Mutations ]----------

    /**
     * Gives the inbox another name.
     */
    public function rename(RenameInboxData $data): void
    {
        $this->fillFromData($data);
        $this->save();
        $this->raise(new InboxRenamed($this->id));
    }

    /**
     * Puts the inbox in the archive; it keeps its members and messages.
     */
    public function archive(): void
    {
        $this->is_archived = true;

        $this->save();

        $this->raise(new InboxArchived($this->id));
    }

    /**
     * Takes the inbox out of the archive.
     */
    public function unarchive(): void
    {
        $this->is_archived = false;

        $this->save();

        $this->raise(new InboxUnarchived($this->id));
    }

    /**
     * Removes the inbox; its members, messages, readers and uploads go with it through their cascading keys.
     */
    #[Override]
    public function delete(): bool
    {
        $inboxId = $this->id;
        $deleted = (bool) parent::delete();

        $this->raise(new InboxDeleted($inboxId));

        return $deleted;
    }

    /**
     * Adds the actor to the inbox's members.
     */
    public function addMember(Actor $actor, InboxAccess $access = InboxAccess::Full): void
    {
        $this->assertNotMember($actor);
        $this->createMember($actor, $access);
        $this->raise(new InboxMemberAdded($this->id, $actor->actorId()));
    }

    /**
     * Removes the actor from the inbox's members.
     */
    public function removeMember(Actor $actor): void
    {
        $this->assertMember($actor);
        $this->members()->forActor($actor)->delete();
        $this->raise(new InboxMemberRemoved($this->id, $actor->actorId()));
    }

    /**
     * Gives the member another access.
     */
    public function changeAccessOf(Actor $actor, InboxAccess $access): void
    {
        $this->membershipOf($actor)->changeAccess($access);
        $this->raise(new InboxMemberUpdated($this->id, $actor->actorId()));
    }

    /**
     * Hides the inbox from the actor's open inboxes.
     */
    public function hideFrom(Actor $actor): void
    {
        $this->membershipOf($actor)->hide();
    }

    /**
     * Pins the actor's tab of the inbox.
     */
    public function pinMember(Actor $actor): void
    {
        $this->membershipOf($actor)->pin();
    }

    /**
     * Takes the actor's tab of the inbox off its pinned tabs.
     */
    public function unpinMember(Actor $actor): void
    {
        $this->membershipOf($actor)->unpin();
    }

    /**
     * Makes the inbox one of the actor's favorites.
     */
    public function addFavoriteOf(Actor $actor): void
    {
        $this->membershipOf($actor)->addFavorite();
    }

    /**
     * Takes the inbox off the actor's favorites.
     */
    public function removeFavoriteOf(Actor $actor): void
    {
        $this->membershipOf($actor)->removeFavorite();
    }

    /**
     * Moves the actor's tab of the inbox between its tabs of the two inboxes; refused when the actor left one of them.
     *
     * @param  Actor  $actor
     * @param  Option<self>  $after
     * @param  Option<self>  $before
     */
    public function moveMember(Actor $actor, Option $after = new None(), Option $before = new None()): void
    {
        $afterMember = $after->map(static fn (self $inbox): InboxMember => $inbox->membershipOf($actor));
        $beforeMember = $before->map(static fn (self $inbox): InboxMember => $inbox->membershipOf($actor));

        $this->membershipOf($actor)->moveBetween($afterMember, $beforeMember);
    }

    /**
     * Records that the actor opened the inbox now; nothing for an actor who is no member.
     */
    public function open(Actor $actor): void
    {
        foreach ($this->firstMembershipsOf($actor) as $member) {
            $member->open();
        }
    }

    /**
     * Records the actor as a reader of the message.
     */
    public function readMessage(Actor $actor, Message $message): void
    {
        $message->read($actor);
    }

    /**
     * Records the actor as a reader of those of the messages it has not read, each only in the version it was shown.
     *
     * @param  Actor  $actor
     * @param  array<string, int>  $versions  the version of each message that was shown, by the message's id
     */
    public function readMessages(Actor $actor, array $versions): void
    {
        $unread = $this->getMessagesUnreadBy($actor, array_keys($versions));

        $shown = $unread->filter(static fn (Message $message): bool => $message->version === $versions[$message->id]);

        Message::readAll($shown, $actor);
    }

    /**
     * Adds the answer a run's final words gave to the message with the reply command, as a reply to it; a message the
     * actor already replied to in that run keeps that one reply, and the dropped answer is announced.
     */
    public function addTaggedReply(Actor $actor, DriverRun $run, Message $target, CreateMessageData $data): Message
    {
        foreach ($target->firstRepliesOfRun($actor, $run) as $reply) {
            $this->raise(new TaggedReplyDropped($this->id, $target->id, $actor->actorId()));

            return $reply;
        }

        return $this->addMessage($actor, Some::create($target), $data);
    }

    /**
     * Adds the reply a run's turn ended with, which answers the given message when there is one.
     *
     * @param  Actor  $actor
     * @param  DriverRun  $run
     * @param  Option<Message>  $repliesTo
     * @param  CreateMessageData  $data
     * @return Message
     */
    public function addTurnReply(Actor $actor, DriverRun $run, Option $repliesTo, CreateMessageData $data): Message
    {
        $message = $this->addMessage($actor, $repliesTo, $data);

        $this->raise(new TurnReplyWritten($this->id, $run->origin(), $message->id));

        return $message;
    }

    /**
     * Adds a message of a member, replying to another one or not, with the files sent with it stored and attached as
     * its uploads; a message that replies to another answers that one for its writer.
     *
     * @param  Actor  $actor
     * @param  Option<Message>  $repliesTo
     * @param  CreateMessageData  $data
     * @param  Option<CarbonInterface>  $writtenAt  when it was written, for one that arrives later
     * @return Message
     */
    public function addMessage(
        Actor $actor,
        Option $repliesTo,
        CreateMessageData $data,
        Option $writtenAt = new None(),
    ): Message {
        $uploads = [];

        foreach ($data->files as $file) {
            $uploads[] = $this->createUpload($actor, CreateUploadData::new($file));
        }

        $message = $this->createMessage($actor, $repliesTo, $data, $writtenAt);

        foreach ($uploads as $upload) {
            $upload->assignMessage($message);
        }

        foreach ($repliesTo as $target) {
            $target->receiptOf($actor)->replyWith($message);
        }

        return $message;
    }

    /**
     * Adds a file a member uploads, to be attached to a message.
     */
    public function addUpload(Actor $actor, CreateUploadData $data): Upload
    {
        return $this->createUpload($actor, $data);
    }

    /**
     * The message of the inbox the actor may see as one of its members; none for an outsider or a message elsewhere.
     *
     * @param  Actor  $actor
     * @param  string  $messageId
     * @return Option<Message>
     */
    public function messageShownTo(Actor $actor, string $messageId): Option
    {
        if (! $this->isShown($actor, $messageId)) {
            return None::create();
        }

        return new Some($this->getMessage($messageId));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function limitToViewer(ModelQuery $query, Actor $viewer): void
    {
        $query->withMember($viewer);
    }

    // ----------[ Relations ]----------

    /**
     * The reactions given to the inbox's messages.
     *
     * @return HasManyThrough<MessageReaction, Message, $this>
     */
    public function reactions(): HasManyThrough
    {
        return $this->hasManyThrough(MessageReaction::class, Message::class);
    }

    /**
     * The inbox's members.
     *
     * @return HasMany<InboxMember, $this>
     */
    public function members(): HasMany
    {
        return $this->hasMany(InboxMember::class);
    }

    /**
     * The membership of the actor; nothing for an actor who is no member.
     *
     * @param  Actor  $actor
     * @return HasMany<InboxMember, $this>
     */
    public function membershipsOf(Actor $actor): HasMany
    {
        return $this->members()->forActor($actor);
    }

    /**
     * The inbox's messages.
     *
     * @return HasMany<Message, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    /**
     * The messages of the inbox, the newest first.
     *
     * @return HasMany<Message, $this>
     */
    public function newestMessages(): HasMany
    {
        return $this->messages()->newestNumberFirst();
    }

    /**
     * Those of the messages that another actor wrote and the actor has not read.
     *
     * @param  Actor  $actor
     * @param  list<string>  $ids
     * @return HasMany<Message, $this>
     */
    public function messagesUnreadBy(Actor $actor, array $ids): HasMany
    {
        return $this->messages()->whereKey($ids)->unreadBy($actor);
    }

    /**
     * The messages another actor wrote that the actor has not read, the oldest first.
     *
     * @param  Actor  $actor
     * @return HasMany<Message, $this>
     */
    public function unreadMessages(Actor $actor): HasMany
    {
        return $this->messages()->unreadBy($actor)->oldestFirst();
    }

    /**
     * The inbox's uploads.
     *
     * @return HasMany<Upload, $this>
     */
    public function uploads(): HasMany
    {
        return $this->hasMany(Upload::class);
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the actor is a member of the inbox.
     */
    public function hasMember(Actor $actor): bool
    {
        return $this->hasMembershipsOf($actor);
    }

    /**
     * Whether the actor takes part in the inbox and does not only read along.
     */
    public function mayWrite(string $actorId): bool
    {
        return $this->members()->where('actor_id', $actorId)->where('access', InboxAccess::Full)->exists();
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function searchHit(): SearchHit
    {
        return SearchHit::of($this, 'inboxes.show', $this->label);
    }

    /**
     * The folder of the uploads volume that holds the files given in the inbox.
     */
    public function uploadFolder(): string
    {
        $folder = strtolower($this->id);

        return "inboxes/{$folder}";
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): InboxResource
    {
        return InboxResource::from($this);
    }

    /**
     * The inbox with its members; its messages scroll below it.
     */
    #[Override]
    public function toRecordReader(): RecordReaderData
    {
        return InboxReaderData::from($this);
    }

    /**
     * An inbox as an item of the inboxes list, linking to its page.
     */
    #[Override]
    public function toListItem(): ListPageItemData
    {
        return InboxListItemData::from($this);
    }

    /**
     * The ids of the actors in the inbox.
     *
     * @return list<string>
     */
    public function memberActorIds(): array
    {
        return $this->members->pluck('actor_id')->values()->all();
    }

    /**
     * The inbox's actions, the same in its list item's menu and on its reader.
     */
    #[Override]
    public function recordActions(): RecordActionsData
    {
        return InboxActionsData::from($this);
    }

    // ----------[ Asserts ]----------

    /**
     * Fails unless the actor is a member of the inbox.
     */
    public function assertMember(Actor $actor): void
    {
        if (! $this->hasMember($actor)) {
            throw InboxRefused::notMember($this->id, $actor->actorId());
        }
    }

    /**
     * Fails when the actor is a member of the inbox already.
     */
    private function assertNotMember(Actor $actor): void
    {
        if ($this->hasMember($actor)) {
            throw InboxRefused::alreadyMember($this->id, $actor->actorId());
        }
    }

    // ----------[ Internals ]----------

    /**
     * The actor's membership of the inbox; refused for an actor who is no member.
     */
    private function membershipOf(Actor $actor): InboxMember
    {
        return $this->firstMembershipsOf($actor)->getOrThrow(InboxRefused::notMember($this->id, $actor->actorId()));
    }

    /**
     * Whether it is shown.
     */
    private function isShown(Actor $actor, string $messageId): bool
    {
        return $this->hasMember($actor) && $this->hasMessage($messageId);
    }

    /**
     * Limits the memberships to the actor's.
     *
     * @param  Builder<InboxMember>  $members
     * @param  Actor  $actor
     * @return Builder<InboxMember>
     */
    private static function membershipOfActor(Builder $members, Actor $actor): Builder
    {
        return $members->forActor($actor);
    }

    /**
     * Limits the members to the actor's, when its tab is pinned.
     *
     * @param  Builder<InboxMember>  $members
     * @param  Actor  $actor
     * @return Builder<InboxMember>
     */
    private static function pinnedMembershipOf(Builder $members, Actor $actor): Builder
    {
        return $members->forActor($actor)->pinned();
    }

    /**
     * Limits the members to the actor's, when the inbox is one of its favorites.
     *
     * @param  Builder<InboxMember>  $members
     * @param  Actor  $actor
     * @return Builder<InboxMember>
     */
    private static function favoriteMembershipOf(Builder $members, Actor $actor): Builder
    {
        return $members->forActor($actor)->favorite();
    }

    /**
     * Limits the messages to those the actor has not read.
     *
     * @param  Builder<Message>  $messages
     * @param  Actor  $actor
     * @return Builder<Message>
     */
    private static function unreadMessagesOf(Builder $messages, Actor $actor): Builder
    {
        return $messages->unreadBy($actor);
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps the inboxes that hold a file.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function holdingUploads(Builder $query): void
    {
        $query->has('uploads');
    }

    /**
     * Limits the query to the inboxes the actor is a member of.
     *
     * @param  Builder<self>  $query
     * @param  Actor  $actor
     */
    #[Scope]
    protected function withMember(Builder $query, Actor $actor): void
    {
        $query->whereHas('members', static fn (Builder $members) => $members->where('actor_id', $actor->actorId()));
    }

    /**
     * Limits the query to the inboxes at least one of the actors is a member of.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $actorIds
     */
    #[Scope]
    protected function withAnyMember(Builder $query, array $actorIds): void
    {
        $query->whereHas('members', static fn (Builder $members) => $members->whereIn('actor_id', $actorIds));
    }

    /**
     * Keeps the inboxes the two actors have to themselves.
     *
     * @param  Builder<self>  $query
     * @param  Actor  $actor
     * @param  Actor  $other
     */
    #[Scope]
    protected function onlyBetween(Builder $query, Actor $actor, Actor $other): void
    {
        $query->withMember($actor)->withMember($other)->has('members', '=', 2);
    }

    /**
     * Keeps the inboxes that are in the archive.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function archived(Builder $query): void
    {
        $query->where('is_archived', true);
    }

    /**
     * Keeps the inboxes that are not in the archive.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function notArchived(Builder $query): void
    {
        $query->where('is_archived', false);
    }

    /**
     * Limits the query to the inboxes the actor is a member of and has not hidden from its open inboxes.
     *
     * @param  Builder<self>  $query
     * @param  Actor  $actor
     */
    #[Scope]
    protected function shownTo(Builder $query, Actor $actor): void
    {
        $query->whereHas('members', static fn (Builder $members) => $members
            ->where('actor_id', $actor->actorId())
            ->where('is_hidden', false));
    }

    /**
     * Orders the inboxes newest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestFirst(Builder $query): void
    {
        $query->orderByDesc('created_at')->orderByDesc('id');
    }

    /**
     * Orders the inboxes by when the actor last opened them, the one opened last first, and newest first among equals.
     *
     * @param  Builder<self>  $query
     * @param  Actor  $actor
     */
    #[Scope]
    protected function lastOpenedFirst(Builder $query, Actor $actor): void
    {
        $query
            ->withMax(['members as last_opened_at' => self::membershipOfActor(?, $actor)], 'opened_at')
            ->orderByDesc('last_opened_at')
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    /**
     * Adds to each inbox where the actor's tab of it stands, as tab_position.
     *
     * @param  Builder<self>  $query
     * @param  Actor  $actor
     */
    #[Scope]
    protected function withTabPosition(Builder $query, Actor $actor): void
    {
        $query->withMax(['members as tab_position' => self::membershipOfActor(?, $actor)], 'tab_position');
    }

    /**
     * Adds to each inbox whether the actor pinned its tab, as pinned_count: 1 when it did and 0 when it did not.
     *
     * @param  Builder<self>  $query
     * @param  Actor  $actor
     */
    #[Scope]
    protected function withPinned(Builder $query, Actor $actor): void
    {
        $query->withCount(['members as pinned_count' => self::pinnedMembershipOf(?, $actor)]);
    }

    /**
     * Limits the query to the actor's favorites.
     *
     * @param  Builder<self>  $query
     * @param  Actor  $actor
     */
    #[Scope]
    protected function favoriteOf(Builder $query, Actor $actor): void
    {
        $query->whereHas('members', self::favoriteMembershipOf(?, $actor));
    }

    /**
     * Adds to each inbox whether it is one of the actor's favorites, as favorite_count: 1 when it is and 0 when it is not.
     *
     * @param  Builder<self>  $query
     * @param  Actor  $actor
     */
    #[Scope]
    protected function withFavorite(Builder $query, Actor $actor): void
    {
        $query->withCount(['members as favorite_count' => self::favoriteMembershipOf(?, $actor)]);
    }

    /**
     * Orders the actor's favorites before the other inboxes, and each of the two newest first.
     *
     * @param  Builder<self>  $query
     * @param  Actor  $actor
     */
    #[Scope]
    protected function favoritesFirst(Builder $query, Actor $actor): void
    {
        $query->withFavorite($actor)->orderByDesc('favorite_count')->newestFirst();
    }

    /**
     * Adds to each inbox how many messages the actor has not read, as unread_count.
     *
     * @param  Builder<self>  $query
     * @param  Actor  $actor
     */
    #[Scope]
    protected function withUnreadCount(Builder $query, Actor $actor): void
    {
        $query->withCount(['messages as unread_count' => self::unreadMessagesOf(?, $actor)]);
    }
}
