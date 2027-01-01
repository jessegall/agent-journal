<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Models;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\Contracts\UserReader;
use App\Engine\Actors\JournalActorType;
use App\Engine\Actors\JournalOwners;
use App\Engine\Actors\UserActorType;
use App\Engine\Data\DataCollection;
use App\Engine\Domains\ChronologicalPosition;
use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Domains\Contracts\ApiRecordProvider;
use App\Engine\Domains\DomainFolder;
use App\Engine\Domains\ExtensionNameReader;
use App\Engine\Domains\FoundByAny;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\QueryLimit;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Search\Attributes\FoundAs;
use App\Engine\Search\Attributes\Searchable;
use App\Engine\Search\Contracts\PrivateRecord;
use App\Engine\Search\Contracts\SearchableRecord;
use App\Engine\Search\Contracts\SearchLimitedRecord;
use App\Engine\Search\SearchHit;
use App\Engine\Sessions\Models\DriverRun;
use App\Enums\Icon;
use App\Http\Attributes\LeadingActionSignal;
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
use Domain\Core\Inboxes\Data\InboxListingData;
use Domain\Core\Inboxes\Data\InboxListItemData;
use Domain\Core\Inboxes\Data\InboxMemberRow;
use Domain\Core\Inboxes\Data\InboxReaderData;
use Domain\Core\Inboxes\Data\RenameInboxData;
use Domain\Core\Inboxes\Dto\MessageOrigin;
use Domain\Core\Inboxes\Dto\TaggedReplyBody;
use Domain\Core\Inboxes\Enums\ColumnMatch;
use Domain\Core\Inboxes\Enums\InboxAccess;
use Domain\Core\Inboxes\Enums\InboxListing;
use Domain\Core\Inboxes\Enums\MessageGuarding;
use Domain\Core\Inboxes\Enums\TagRefusal;
use Domain\Core\Inboxes\Events\InboxArchived;
use Domain\Core\Inboxes\Events\InboxCreated;
use Domain\Core\Inboxes\Events\InboxDeleted;
use Domain\Core\Inboxes\Events\InboxEvent;
use Domain\Core\Inboxes\Events\InboxGiven;
use Domain\Core\Inboxes\Events\InboxListingChanged;
use Domain\Core\Inboxes\Events\InboxMemberAdded;
use Domain\Core\Inboxes\Events\InboxMemberRemoved;
use Domain\Core\Inboxes\Events\InboxMemberUpdated;
use Domain\Core\Inboxes\Events\InboxRenamed;
use Domain\Core\Inboxes\Events\InboxUnarchived;
use Domain\Core\Inboxes\Events\TaggedReplyDropped;
use Domain\Core\Inboxes\Events\TaggedReplyRefused;
use Domain\Core\Inboxes\Events\TurnReplyWritten;
use Domain\Core\Inboxes\Exceptions\InboxRefused;
use Domain\Core\Inboxes\Models\Concerns\Api\InboxRelationApi;
use Domain\Core\Inboxes\Replies\ImportantTag;
use Domain\Core\Inboxes\Resources\InboxResource;
use Domain\Core\Inboxes\Support\AgentMessageGate;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\Relation;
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
 * @property ClearableOption<string> $owner_actor_id
 * @property int $label_revision
 * @property list<string> $work_subjects
 * @property Carbon|null $naming_until
 * @property ClearableOption<string> $made_by_extension
 * @property bool $is_unlisted
 * @property list<string> $left_user_ids
 * @property-read Collection<int, AwaitedReader> $awaitedReaders
 * @property-read int|null $awaited_readers_count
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
 * @property-read mixed $last_written_at
 * @property-read int $unread_count
 *
 * @method static \App\Engine\Domains\ModelQuery<static> archived()
 * @method static \App\Engine\Domains\ModelQuery<static> changeableBy(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> containingWords(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> holdingMessage(string $messageId)
 * @method static \App\Engine\Domains\ModelQuery<static> holdingTerms(list<string> $attributes, \App\Engine\Search\Dto\SearchTerms $terms)
 * @method static \App\Engine\Domains\ModelQuery<static> holdingUploads()
 * @method static \App\Engine\Domains\ModelQuery<static> holdingWordsIn(list<string> $attributes, string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> lastOpenedFirst(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> lastWrittenFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> listed()
 * @method static \App\Engine\Domains\ModelQuery<static> namedFirst(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> notArchived()
 * @method static \App\Engine\Domains\ModelQuery<static> onlyBetween(\App\Engine\Actors\Contracts\Actor $actor, \App\Engine\Actors\Contracts\Actor $other)
 * @method static \App\Engine\Domains\ModelQuery<static> onlyNewestSeenMessages(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> ownedBy(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> prioritizingIds(string $encodedIds)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> shownTo(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> visibleTo(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> withAnyMember(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> withLastWrittenAt()
 * @method static \App\Engine\Domains\ModelQuery<static> withMember(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> withMemberNamed(string $words, \App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> withNobodyBut(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> withSelectedMembers()
 * @method static \App\Engine\Domains\ModelQuery<static> withUnreadCount(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> withUsers()
 * @method static \App\Engine\Domains\ModelQuery<static> withUsersFor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> withWriter(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> withoutUsers()
 *
 * @mixin \Eloquent
 */
#[Table('inboxes')]
#[LeadingActionSignal]
#[ReloadSignal(InboxEvent::class)]
#[Searchable('label', 'messages.body', 'uploads.name')]
#[FoundAs(Icon::Speech, 'inboxes.search.chat', new Some('inboxes.search.message'))]
#[Mentionable(['chat', 'inbox', 'conversation'], ['label' => ColumnMatch::CloseText])]
final class Inbox extends RootModel implements
    ActionableRecord,
    ApiRecordProvider,
    ListedRecord,
    PrivateRecord,
    ReadableRecord,
    SearchableRecord,
    SearchLimitedRecord
{
    use InboxRelationApi;
    use MatchesWords;

    /**
     * How many of the newest messages are read to find those a new one would stand between.
     */
    private const int NEIGHBOUR_SEARCH_LIMIT = 10;

    protected const string WORDS_COLUMN = 'label';

    protected $attributes = [
        'is_archived' => false,
        'is_unlisted' => false,
        'label_revision' => 0,
        'work_subjects' => '[]',
        'left_user_ids' => '[]',
    ];

    /**
     * What the maker of the inbox worked for and who left it are internal to the domain.
     *
     * @var list<string>
     */
    protected $hidden = ['work_subjects', 'left_user_ids'];

    /**
     * {@inheritDoc}
     *
     * @column work_subjects list<string>
     * @column left_user_ids list<string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'owner_actor_id' => ClearableOption::class,
            'made_by_extension' => ClearableOption::class,
            'is_unlisted' => 'boolean',
            'is_archived' => 'boolean',
            'label_revision' => 'integer',
            'naming_until' => 'datetime',
            'last_written_at' => 'datetime',
            'unread_count' => 'integer',
            'work_subjects' => 'array',
            'left_user_ids' => 'array',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new inbox with no members yet.
     *
     * @param  CreateInboxData  $data
     * @param  list<Actor>  $members  each of them once
     * @param  list<string>  $workSubjects  what its maker works for, so the inbox allows no more than that did; empty for
     *                                      a user, who works in no turn
     * @param  Option<string>  $ownerId
     * @return self
     */
    public static function create(
        CreateInboxData $data,
        array $members,
        array $workSubjects = [],
        Option $ownerId = new None(),
    ): self {
        $inbox = new self();

        $inbox->fillFromData($data);

        $inbox->owner_actor_id = $ownerId;
        $inbox->work_subjects = $workSubjects;

        $inbox->save();

        $inbox->raise(new InboxCreated($inbox->id));

        $inbox->addFirstMembers($members);

        return $inbox;
    }

    // ----------[ Mutations ]----------

    /**
     * Gives the inbox another name; one thought up for an earlier name leaves a newer one as it is.
     *
     * @param  RenameInboxData  $data
     * @param  Option<int>  $expectedRevision  that of the name it was thought up for; none for a name a user gives
     */
    public function rename(RenameInboxData $data, Option $expectedRevision = new None()): void
    {
        $isTooLate = $expectedRevision
            ->filterNot(fn (int $revision): bool => $revision === $this->label_revision)
            ->isDefined();

        if ($isTooLate) {
            return;
        }

        if (! $expectedRevision->isDefined()) {
            $this->assertChangeableByHand();
        }

        $this->fillFromData($data);

        $this->label_revision++;
        $this->naming_until = null;

        $this->save();

        $this->raise(new InboxRenamed($this->id));
    }

    /**
     * Records that another name is being made for the inbox, until the time at which that is given up.
     */
    public function awaitName(Carbon $until): void
    {
        $this->naming_until = $until;

        $this->save();

        $this->raise(new InboxRenamed($this->id));
    }

    /**
     * Puts the inbox in the archive; it keeps its members and messages.
     */
    public function archive(): void
    {
        $this->assertChangeableByHand();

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

        $this->raise(new InboxUnarchived($this->id, $this->memberActorIds()));
    }

    /**
     * Removes the inbox; its members, messages, readers and uploads go with it through their cascading keys.
     */
    #[Override]
    public function delete(): bool
    {
        $this->assertChangeableByHand();

        $inboxId = $this->id;
        $memberActorIds = $this->memberActorIds();

        Upload::deleteFilesOnceUnused($this->uploads()->textsOf('stored_path'));

        $deleted = (bool) parent::delete();

        $this->raise(new InboxDeleted($inboxId, $memberActorIds));

        return $deleted;
    }

    /**
     * Adds the actor to the inbox's members; the journal itself is refused.
     */
    public function addMember(Actor $actor, InboxAccess $access = InboxAccess::Full): void
    {
        self::assertNotJournal($actor);

        $this->assertNotMember($actor);
        $this->createMember($actor, $access);
        $this->raise(new InboxMemberAdded($this->id, $actor->actorId()));
    }

    /**
     * Adds the actors a new inbox begins with, who were asked to be different ones; the journal itself is refused.
     *
     * @param  list<Actor>  $actors
     */
    private function addFirstMembers(array $actors): void
    {
        $actorIds = array_map(static fn (Actor $actor): string => $actor->actorId(), $actors);

        $this->assertNoneRepeated($actorIds);

        array_walk($actors, self::assertNotJournal(...));

        InboxMember::createFor($this, $actorIds);

        foreach ($actorIds as $actorId) {
            $this->raise(new InboxMemberAdded($this->id, $actorId));
        }
    }

    /**
     * Gives the inbox to the actor, who becomes its owner. One who takes no part in it yet becomes a member; what a member
     * already had stays.
     */
    public function giveTo(Actor $newOwner): void
    {
        $this->owner_actor_id = new Some($newOwner->actorId());

        $this->save();

        if (! $this->hasMember($newOwner)) {
            $this->addMember($newOwner);
        }

        $this->raise(new InboxGiven($this->id));
    }

    /**
     * Removes the actor from the inbox's members.
     */
    public function removeMember(Actor $actor): void
    {
        $this->assertMember($actor);

        $this->members()->forActor($actor)->delete();

        new AwaitedReader()->newQuery()->forActor($actor)->where('inbox_id', $this->id)->delete();

        // What the user behind it wrote stays in the inbox.
        $userId = app(ActorUserReader::class)->userIdOf($actor->actorId());

        if (! in_array($userId, $this->left_user_ids, true)) {
            $this->left_user_ids = [...$this->left_user_ids, $userId];

            $this->save();
        }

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
     * Hides the inboxes from the actor's open ones, written together; refused for an actor who is no member of one.
     *
     * @param  Actor  $actor
     * @param  list<self>  $inboxes
     */
    public static function hideAllFrom(Actor $actor, array $inboxes): void
    {
        $members = InboxMember::queryUnder(self::query())
            ->havingOneOf('inbox_id', array_column($inboxes, 'id'))
            ->forActor($actor)
            ->get()
            ->keyBy('inbox_id');

        self::assertMemberOfAll($inboxes, $members, $actor);

        InboxMember::hideAll($members->values()->all());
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
        foreach (array_chunk($versions, QueryLimit::RECORD_LIMIT, preserve_keys: true) as $part) {
            $unread = $this->getMessagesUnreadBy($actor, array_keys($part));

            $shown = $unread->filter(
                static fn (Message $message): bool => $message->version === $part[$message->id],
            );

            Message::readAll($shown, $actor);
        }
    }

    /**
     * Announces that words the actor addressed with a reply command stay in this inbox.
     *
     * @param  Actor  $actor
     * @param  TaggedReplyBody  $reply
     * @param  TagRefusal  $reason
     */
    public function refuseTaggedWords(Actor $actor, TaggedReplyBody $reply, TagRefusal $reason): void
    {
        $this->raise(new TaggedReplyRefused($this->id, $actor->actorId(), $reply->inboxId, $reason));
    }

    /**
     * Adds the answer a run's words gave to the message with the reply command, as a reply to it. A message the actor
     * already replied to in that run gets the words as a new message, unless a reply holds the same words already, which
     * is announced.
     *
     * @param  Actor  $actor
     * @param  Message  $target
     * @param  CreateMessageData  $data
     * @param  Collection<int, Message>  $replies  the replies of the actor to the target in that run
     * @param  MessageOrigin  $origin
     * @return Message
     */
    public function addTaggedReply(
        Actor $actor,
        Message $target,
        CreateMessageData $data,
        Collection $replies,
        MessageOrigin $origin = new MessageOrigin(),
    ): Message {
        $tag = new ImportantTag();
        $words = trim($tag->without($data->body));
        $isMarked = $tag->isIn($data->body);

        foreach ($replies as $reply) {
            // Words that are now called important say more than the same words without the tag.
            if (trim($reply->body) === $words && ($reply->is_important || ! $isMarked)) {
                $this->raise(new TaggedReplyDropped($this->id, $target->id, $actor->actorId()));

                return $reply;
            }
        }

        if ($replies->isNotEmpty()) {
            return $this->addMessage($actor, $data, $origin);
        }

        return $this->addMessage($actor, $data, $origin, Some::create($target));
    }

    /**
     * Adds the reply a run's turn ended with, which answers the given message when there is one.
     *
     * @param  Actor  $actor
     * @param  DriverRun  $run
     * @param  CreateMessageData  $data
     * @param  MessageOrigin  $origin
     * @param  Option<Message>  $repliesTo
     * @return Message
     */
    public function addTurnReply(
        Actor $actor,
        DriverRun $run,
        CreateMessageData $data,
        MessageOrigin $origin = new MessageOrigin(),
        Option $repliesTo = new None(),
    ): Message {
        $message = $this->addMessage($actor, $data, $origin, $repliesTo);

        $this->raise(new TurnReplyWritten($this->id, $run->origin(), $message->id));

        return $message;
    }

    /**
     * Adds a message of a member, replying to another one or not, with the files sent with it stored and attached as
     * its uploads; a message that replies to another answers that one for its writer. An agent's words that already
     * stand there are not written again: that message is given, and answers the one in their place.
     *
     * @param  Actor  $actor
     * @param  CreateMessageData  $data
     * @param  MessageOrigin  $origin
     * @param  Option<Message>  $repliesTo
     * @return Message
     */
    public function addMessage(
        Actor $actor,
        CreateMessageData $data,
        MessageOrigin $origin = new MessageOrigin(),
        Option $repliesTo = new None(),
    ): Message {
        $numberedOrigin = $origin;

        if ($origin->guarding !== MessageGuarding::JournalWords) {
            $isAnswered = $origin->guarding === MessageGuarding::Answered;

            app(AgentMessageGate::class)->assertMayWrite($actor->actorId(), $this->id, $data->body, $isAnswered);
        }

        foreach ($this->newestForRepeat($actor, $data, $origin) as $newest) {
            foreach ($this->repeatAmong($newest, $actor, $data, $numberedOrigin, $repliesTo) as $standing) {
                $standing->takeOver($data, $numberedOrigin, $repliesTo);

                foreach ($repliesTo as $target) {
                    $target->receiptOf($actor)->replyWith($standing);
                }

                return $standing;
            }

            $numberedOrigin = $numberedOrigin->numbered((int) $newest->max('number') + 1);
        }

        $uploads = [];

        foreach ($data->uploads() as $upload) {
            $uploads[] = $this->createUpload($actor, $upload);
        }

        $message = $this->createMessage($actor, $repliesTo, $data, $numberedOrigin);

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
     * Keeps whether the chat stands in the lists; refused for a chat of somebody else, and for one that has messages and
     * no extension yet.
     */
    public function changeListing(InboxListingData $data): void
    {
        $extension = DomainFolder::extensionNameOf($data->extensionDomain);

        $this->assertOfExtension($extension);

        $this->made_by_extension = new Some($extension);
        $this->is_unlisted = $data->listing->is(InboxListing::Unlisted);

        $this->save();

        $this->raise(new InboxListingChanged($this->id));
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
     * The membership of the actor who takes part; nothing for one who only reads along or is no member.
     *
     * @param  string  $actorId
     * @return HasMany<InboxMember, $this>
     */
    public function writingMembershipsOf(string $actorId): HasMany
    {
        return $this->members()->forActorId($actorId)->withFullAccess();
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
     * Who still has to read which message of the inbox.
     *
     * @return HasMany<AwaitedReader, $this>
     */
    public function awaitedReaders(): HasMany
    {
        return $this->hasMany(AwaitedReader::class);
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
     * Whether the actor has read a message of somebody else that is newer than the given one, since it joined.
     */
    public function hasNewerReadBy(Actor $actor, Message $message): bool
    {
        return $this->newestMessages()
            ->where('messages.created_at', '>=', $this->membershipsOf($actor)->onlyJoinedSecond()->toBase())
            ->writtenByOthersThan($actor)
            ->readBy($actor)
            ->option()
            ->filter(static fn (Message $newest): bool => $newest->number > $message->number)
            ->isDefined();
    }

    /**
     * Whether the actor takes part in the inbox and does not only read along.
     */
    public function mayWrite(string $actorId): bool
    {
        return $this->hasWritingMembershipsOf($actorId);
    }

    /**
     * Whether another name is being made for it now.
     */
    public function isNaming(): bool
    {
        return (bool) $this->naming_until?->isFuture();
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function searchHit(): SearchHit
    {
        return SearchHit::of($this, 'inboxes.show', $this->label)->naming($this->isNaming());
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
        if ($this->hasAttribute('selected_members')) {
            /**
             * @var DataCollection<int, InboxMemberRow> $selected
             */
            $selected = $this->getAttribute('selected_members');
            $members = $this->members()->getQuery()->hydrate($selected->toArray());

            $this->setRelation('members', $members);
        }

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
     * Refuses a user who changes by hand a chat that an extension keeps out of the lists.
     */
    private function assertChangeableByHand(): void
    {
        $actor = app(CurrentActor::class)->acting();
        $isByUser = $actor->filter(new UserActorType()->includes(...))->isDefined();

        if (! $this->asResource()->isListed() && $isByUser) {
            throw InboxRefused::kept();
        }
    }

    /**
     * Refuses inboxes of which one does not have the actor as a member.
     *
     * @param  array<array-key, self>  $inboxes
     * @param  Collection<array-key, InboxMember>  $members  by the id of their inbox
     * @param  Actor  $actor
     * @return void
     */
    private static function assertMemberOfAll(array $inboxes, Collection $members, Actor $actor): void
    {
        foreach ($inboxes as $inbox) {
            if (! $members->has($inbox->id)) {
                throw InboxRefused::notMember($inbox->id, $actor->actorId());
            }
        }
    }

    /**
     * Refuses actors of whom one stands twice.
     *
     * @param  array<array-key, string>  $actorIds
     * @return void
     */
    private function assertNoneRepeated(array $actorIds): void
    {
        foreach (array_diff_key($actorIds, array_unique($actorIds)) as $repeatedId) {
            throw InboxRefused::alreadyMember($this->id, $repeatedId);
        }
    }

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

    /**
     * Fails for the journal itself, which writes in any inbox and is a member of none.
     */
    private static function assertNotJournal(Actor $actor): void
    {
        if (new JournalActorType()->includes($actor)) {
            throw InboxRefused::journalIsNoMember();
        }
    }

    // ----------[ Internals ]----------

    /**
     * Refuses an extension the chat is not of.
     */
    private function assertOfExtension(string $extension): void
    {
        $isOwn = $this->made_by_extension
            ->map(static fn (string $maker): bool => $maker === $extension)
            ->getOrElse(! $this->messages()->exists());

        if (! $isOwn) {
            throw InboxRefused::ofAnotherMaker();
        }
    }

    /**
     * The newest messages of the inbox, read to find a repeat of an agent's words; none for words of anybody else, with
     * files, to many or of the journal, which are never a repeat.
     *
     * @param  Actor  $actor
     * @param  CreateMessageData  $data
     * @param  MessageOrigin  $origin
     * @return Option<Collection<int, Message>>
     */
    private function newestForRepeat(Actor $actor, CreateMessageData $data, MessageOrigin $origin): Option
    {
        $isJudged = $origin->guarding !== MessageGuarding::JournalWords
            && $origin->bulkId->isEmpty()
            && $data->uploads() === []
            && app(AgentMessageGate::class)->isAgent($actor->actorId());

        if (! $isJudged) {
            return new None();
        }

        return new Some($this->newestMessages()->limit(self::NEIGHBOUR_SEARCH_LIMIT)->get());
    }

    /**
     * The message that says the words already, right before or after the place they would take; none for one that
     * answers another message than they do.
     *
     * @param  Collection<int, Message>  $newest
     * @param  Actor  $actor
     * @param  CreateMessageData  $data
     * @param  MessageOrigin  $origin
     * @param  Option<Message>  $repliesTo
     * @return Option<Message>
     */
    private function repeatAmong(
        Collection $newest,
        Actor $actor,
        CreateMessageData $data,
        MessageOrigin $origin,
        Option $repliesTo = new None(),
    ): Option {
        $repeat = self::neighboursIn($newest, $origin->writtenAt)->first(
            static fn (Message $message): bool => $message->actor_id === $actor->actorId()
                && $message->says($data->body)
                && $message->mayStandFor($repliesTo),
        );

        return Option::fromValue($repeat);
    }

    /**
     * The messages a new one of the moment would stand between; the last in the chat alone for one written now.
     *
     * @param  Collection<int, Message>  $newest
     * @param  Option<CarbonInterface>  $writtenAt
     * @return Collection<int, Message>
     */
    private static function neighboursIn(Collection $newest, Option $writtenAt = new None()): Collection
    {
        $inChat = $newest->sortByDesc(
            static fn (Message $message): string => ChronologicalPosition::of($message)->toText(),
        )->values();

        foreach ($writtenAt as $moment) {
            $before = $inChat->search(static fn (Message $message): bool => $message->created_at->lte($moment));
            $from = $inChat->count() - 1;

            if ($before !== false) {
                $from = max($before - 1, 0);
            }

            $length = $before === false || $before === 0 ? 1 : 2;

            return $inChat->slice($from, $length);
        }

        return $inChat->take(1);
    }

    /**
     * The actor's membership of the inbox; refused for an actor who is no member.
     */
    private function membershipOf(Actor $actor): InboxMember
    {
        return $this->firstMembershipsOf($actor)->getOrThrow(InboxRefused::notMember($this->id, $actor->actorId()));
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
     * Limits what still has to be read in the inbox to what the actor has to read.
     *
     * @param  Builder<AwaitedReader>  $readers
     * @param  Actor  $actor
     * @return Builder<AwaitedReader>
     */
    private static function readingsOf(Builder $readers, Actor $actor): Builder
    {
        return $readers->forActor($actor);
    }

    /**
     * Whose membership lets the actor see an inbox: its own, and that of the user it works for.
     *
     * @param  Actor  $actor
     * @return list<string>
     */
    private static function memberIdsFor(Actor $actor): array
    {
        return array_values(array_unique([$actor->actorId(), app(ActorUserReader::class)->userOf($actor)]));
    }

    /**
     * Keeps the members that are users.
     *
     * @param  Builder<InboxMember>  $members
     */
    private static function keepUsers(Builder $members): void
    {
        $members->whereIn('actor_id', app(UserReader::class)->ids());
    }

    // ----------[ Scopes ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function limitToViewer(ModelQuery $query, Actor $viewer): void
    {
        $query->visibleTo($viewer);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function limitSearch(ModelQuery $query, Actor $viewer): void
    {
        if (new UserActorType()->includes($viewer)) {
            $query->listed();
        }
    }

    /**
     * Leaves out the chats that a running extension keeps out of the lists.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function listed(Builder $query): void
    {
        $running = app(ExtensionNameReader::class)->running();

        $query->whereNot(self::unlistedOf(?, $running));
    }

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
     * Keeps the inbox the message stands in.
     *
     * @param  Builder<self>  $query
     * @param  string  $messageId
     */
    #[Scope]
    protected function holdingMessage(Builder $query, string $messageId): void
    {
        $query->whereHas('messages', static fn (Builder $messages) => $messages->whereKey($messageId));
    }

    /**
     * Limits the query to the inboxes the actors own.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $actorIds
     */
    #[Scope]
    protected function ownedBy(Builder $query, array $actorIds): void
    {
        $query->whereIn('owner_actor_id', $actorIds);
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
        $query->withAnyMember([$actor->actorId()]);
    }

    /**
     * Limits the query to the inboxes the actor may see: those it or the user it works for is a member of, and those the
     * agents of that user keep among themselves. The owner of the journal reads along in each.
     *
     * @param  Builder<self>  $query
     * @param  Actor  $actor
     */
    #[Scope]
    protected function visibleTo(Builder $query, Actor $actor): void
    {
        if (app(JournalOwners::class)->includes($actor)) {
            return;
        }

        $agentIds = app(ActorUserReader::class)->idsBeside($actor);
        $memberIds = self::memberIdsFor($actor);

        // The inboxes of all of them first, so the database looks at those alone and never at every inbox there is.
        $query->withAnyMember([...$memberIds, ...$agentIds]);

        $query->where(self::ofMembersOrNoUsers(?, $memberIds));
    }

    /**
     * Limits the query to those of the inboxes the actor may see that a user is in, so it never walks over what agents
     * say among themselves.
     *
     * @param  Builder<self>  $query
     * @param  Actor  $actor
     */
    #[Scope]
    protected function withUsersFor(Builder $query, Actor $actor): void
    {
        $query->listed();

        if (app(JournalOwners::class)->includes($actor)) {
            $query->withUsers();

            return;
        }

        $query->withAnyMember(self::memberIdsFor($actor));

        // An inbox a user is a member of has a user in it already.
        if (app(UserReader::class)->among([$actor->actorId()]) === []) {
            $query->withUsers();
        }
    }

    /**
     * Limits the query to the inboxes in which nobody but these actors takes part.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $actorIds
     */
    #[Scope]
    protected function withNobodyBut(Builder $query, array $actorIds): void
    {
        $query->whereDoesntHave('members', static fn (Builder $members) => $members->whereNotIn('actor_id', $actorIds));
    }

    /**
     * Limits the query to the inboxes with at least one user among their members.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withUsers(Builder $query): void
    {
        $ofUsers = InboxMember::queryUnder(self::query())->select('inbox_id')->where(self::keepUsers(...));

        FoundByAny::keep($query, [$ofUsers->toBase()]);
    }

    /**
     * Limits the query to the inboxes without any user among their members.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withoutUsers(Builder $query): void
    {
        $query->whereDoesntHave('members', self::keepUsers(...));
    }

    /**
     * Limits the query to the inboxes the actor takes part in, and does not only read along.
     *
     * @param  Builder<self>  $query
     * @param  Actor  $actor
     */
    #[Scope]
    protected function withWriter(Builder $query, Actor $actor): void
    {
        $query->whereHas('members', static fn (Builder $members) => $members
            ->where('actor_id', $actor->actorId())
            ->where('access', InboxAccess::Full));
    }

    /**
     * Limits the query to the inboxes whose name, members and settings the actor may change: those that are the
     * actor's, and of those without an owner the ones it takes part in.
     *
     * @param  Builder<self>  $query
     * @param  Actor  $actor
     */
    #[Scope]
    protected function changeableBy(Builder $query, Actor $actor): void
    {
        $query->where(self::ownedOrWritten(?, $actor));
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
        // The members' inboxes are read by their ids, so the database never walks every inbox to look for one of them.
        FoundByAny::keep($query, [
            InboxMember::queryUnder(self::query())->whereIn('actor_id', $actorIds)->select('inbox_id')->toBase(),
        ]);
    }

    /**
     * Keeps the inboxes with a member, other than the actor, whose name holds the words.
     *
     * @param  Builder<self>  $query
     * @param  string  $words
     * @param  Actor  $actor
     */
    #[Scope]
    protected function withMemberNamed(Builder $query, string $words, Actor $actor): void
    {
        $literal = addcslashes($words, '%_\\');

        $query->whereHas('members', static fn (Builder $members): Builder => $members
            ->whereNot('actor_id', $actor->actorId())
            ->whereRelation('member', 'name', 'ilike', "%{$literal}%"));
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
        $query->listed()->whereHas('members', static fn (Builder $members) => $members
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
     * Orders the inboxes by their newest message, the last written first; one without a message stands last.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function lastWrittenFirst(Builder $query): void
    {
        $newest = Relation::noConstraints($this->messages(...))->getQuery()
            ->whereColumn('messages.inbox_id', 'inboxes.id')
            ->selectRaw("coalesce(max(messages.created_at), '-infinity')");

        $query->orderByDesc($newest)->orderByDesc('id');
    }

    /**
     * Orders the inboxes with the given ids first.
     *
     * @param  Builder<self>  $query
     * @param  string  $encodedIds  inbox ids in a JSON array
     */
    #[Scope]
    protected function prioritizingIds(Builder $query, string $encodedIds): void
    {
        $query->orderByRaw('(inboxes.id in (select jsonb_array_elements_text(?::jsonb))) desc', [$encodedIds]);
    }

    /**
     * Selects when something was last written in each inbox: its newest message, or when it was created without one.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withLastWrittenAt(Builder $query): void
    {
        $newest = Relation::noConstraints($this->messages(...))->getQuery()
            ->whereColumn('messages.inbox_id', 'inboxes.id')
            ->selectRaw('coalesce(max(messages.created_at), inboxes.created_at)');

        $query->addSelect(['last_written_at' => $newest]);
    }

    /**
     * Selects all members of each inbox returned by the query.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withSelectedMembers(Builder $query): void
    {
        $members = Relation::noConstraints($this->members(...))->getQuery()
            ->whereColumn('inbox_members.inbox_id', 'inboxes.id')
            ->selectRaw("coalesce(jsonb_agg(to_jsonb(inbox_members) order by inbox_members.id), '[]'::jsonb)");

        $query->addSelect(['selected_members' => $members])->withCasts([
            'selected_members' => DataCollection::asCast(InboxMemberRow::class),
        ]);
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
     * Reads of each inbox the actor is in only the newest message it wrote or has read since it joined, looked up inbox by
     * inbox.
     *
     * @param  Builder<self>  $query
     * @param  Actor  $actor
     */
    #[Scope]
    protected function onlyNewestSeenMessages(Builder $query, Actor $actor): void
    {
        $joinedAt = Relation::noConstraints($this->members(...))->getQuery()
            ->whereColumn('inbox_members.inbox_id', 'inboxes.id')
            ->forActor($actor)
            ->onlyJoinedSecond();

        $newestSeen = Relation::noConstraints($this->messages(...))->getQuery()
            ->whereColumn('messages.inbox_id', 'inboxes.id')
            ->where('messages.created_at', '>=', $joinedAt)
            ->readBy($actor)
            ->lastUpTo(1);

        $query->withMember($actor)->joinLateral($newestSeen, 'newest_seen')->select('newest_seen.*');
    }

    /**
     * Adds to each inbox how many messages the actor has not read, as unread_count; zero for one the actor is not in.
     *
     * @param  Builder<self>  $query
     * @param  Actor  $actor
     */
    #[Scope]
    protected function withUnreadCount(Builder $query, Actor $actor): void
    {
        $membership = Relation::noConstraints($this->members(...))->getQuery()
            ->whereColumn('inbox_members.inbox_id', 'inboxes.id')
            ->forActor($actor);

        $query->withCount([
            'awaitedReaders as unread_count' => static fn (Builder $readers) => self::readingsOf($readers, $actor)
                ->whereExists($membership->toBase()),
        ]);
    }

    /**
     * Narrows the inboxes to those of the members and those no user is in.
     *
     * @param  Builder<self>  $inboxes
     * @param  list<string>  $memberIds
     */
    private static function ofMembersOrNoUsers(Builder $inboxes, array $memberIds): void
    {
        $inboxes->withAnyMember($memberIds)->orWhere(self::withoutAnyUser(...));
    }

    /**
     * Narrows the inboxes to those no user is in.
     *
     * @param  Builder<self>  $others
     */
    private static function withoutAnyUser(Builder $others): void
    {
        $others->withoutUsers();
    }

    /**
     * Narrows the inboxes to those the actor owns and unowned ones the actor writes in.
     *
     * @param  Builder<self>  $inboxes
     * @param  Actor  $actor
     */
    private static function ownedOrWritten(Builder $inboxes, Actor $actor): void
    {
        $inboxes->where('owner_actor_id', $actor->actorId())->orWhere(self::unownedWritten(?, $actor));
    }

    /**
     * Narrows the inboxes to unowned ones the actor writes in.
     *
     * @param  Builder<self>  $unowned
     * @param  Actor  $actor
     */
    private static function unownedWritten(Builder $unowned, Actor $actor): void
    {
        $unowned->whereNull('owner_actor_id')->withWriter($actor);
    }

    /**
     * The condition of a chat one of the running extensions keeps unlisted.
     *
     * @param  Builder<self>  $unlisted
     * @param  list<string>  $running
     */
    private static function unlistedOf(Builder $unlisted, array $running): void
    {
        $unlisted->where('is_unlisted', true)->whereIn('made_by_extension', $running);
    }
}
