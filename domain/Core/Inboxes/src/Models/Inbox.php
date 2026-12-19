<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ChronologicalPosition;
use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Domains\RootModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Models\DriverRun;
use App\Http\Data\ListPageItemData;
use App\Http\Data\RecordActionsData;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ActionableRecord;
use App\Http\Pages\Contracts\ListedRecord;
use App\Http\Pages\Contracts\ReadableRecord;
use Carbon\CarbonInterface;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Data\CreateUploadData;
use Domain\Core\Inboxes\Data\InboxActionsData;
use Domain\Core\Inboxes\Data\InboxListItemData;
use Domain\Core\Inboxes\Data\InboxReaderData;
use Domain\Core\Inboxes\Data\UpdateInboxData;
use Domain\Core\Inboxes\Data\UpdateInboxMemberData;
use Domain\Core\Inboxes\Dto\TurnPresentation;
use Domain\Core\Inboxes\Dto\TurnReply;
use Domain\Core\Inboxes\Events\InboxCreated;
use Domain\Core\Inboxes\Events\InboxDeleted;
use Domain\Core\Inboxes\Events\InboxEvent;
use Domain\Core\Inboxes\Events\InboxMemberAdded;
use Domain\Core\Inboxes\Events\InboxMemberRemoved;
use Domain\Core\Inboxes\Events\InboxUpdated;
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
 * @property string $id
 * @property string $label
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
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
 *
 * @method static \App\Engine\Domains\ModelQuery<static> containingWords(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> holdingMessage(string $messageId)
 * @method static \App\Engine\Domains\ModelQuery<static> holdingUpload(string $uploadId)
 * @method static \App\Engine\Domains\ModelQuery<static> holdingUploads()
 * @method static \App\Engine\Domains\ModelQuery<static> lastOpenedFirst(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> shownTo(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> withMember(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> withTabPosition(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> withUnreadCount(\App\Engine\Actors\Contracts\Actor $actor)
 *
 * @mixin \Eloquent
 */
#[Table('inboxes')]
#[ReloadSignal(InboxEvent::class)]
final class Inbox extends RootModel implements ActionableRecord, ListedRecord, ReadableRecord
{
    use InboxRelationApi;
    use MatchesWords;

    /**
     * The words column.
     */
    protected const string WORDS_COLUMN = 'label';

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'unread_count' => 'integer',
            'tab_position' => 'float',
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
     * Records that the actor was shown the messages in the turn, as a read of each.
     *
     * @param  Actor  $actor
     * @param  DriverRun  $run
     * @param  iterable<Message>  $messages
     * @param  TurnPresentation  $presentation
     */
    public function present(Actor $actor, DriverRun $run, iterable $messages, TurnPresentation $presentation): void
    {
        $this->assertPresentedTo($actor, $presentation);

        foreach ($messages as $message) {
            $message->read($actor);

            $message->receiptOf($actor)->present($run, $presentation);
        }
    }

    /**
     * Changes the inbox to the given values.
     */
    public function updateWith(UpdateInboxData $data): void
    {
        $this->fillFromData($data);
        $this->save();
        $this->raise(new InboxUpdated($this->id));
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
    public function addMember(Actor $actor): void
    {
        $this->assertNotMember($actor);
        $this->createMember($actor);
        $this->raise(new InboxMemberAdded($this->id, $actor->getKey()));
    }

    /**
     * Removes the actor from the inbox's members.
     */
    public function removeMember(Actor $actor): void
    {
        $this->assertMember($actor);
        $this->members()->forActor($actor)->delete();
        $this->raise(new InboxMemberRemoved($this->id, $actor->getKey()));
    }

    /**
     * Changes the actor's own membership of the inbox.
     */
    public function updateMember(Actor $actor, UpdateInboxMemberData $data): void
    {
        $this->assertMember($actor);

        $member = $this->firstMembershipsOf($actor)->get();

        $member->updateWith($data);
    }

    /**
     * Moves the actor's tab of the inbox between its tabs of the two inboxes.
     *
     * @param  Actor  $actor
     * @param  Option<self>  $after
     * @param  Option<self>  $before
     */
    public function moveMember(Actor $actor, Option $after = new None(), Option $before = new None()): void
    {
        $this->assertMember($actor);

        $member = $this->firstMembershipsOf($actor)->get();

        $afterMember = $after->map(static fn (self $inbox): InboxMember => $inbox->firstMembershipsOf($actor)->get());
        $beforeMember = $before->map(static fn (self $inbox): InboxMember => $inbox->firstMembershipsOf($actor)->get());

        $member->moveBetween($afterMember, $beforeMember);
    }

    /**
     * Records the actor as a reader of the messages others wrote that it was shown, and, for a member, that it opened the
     * inbox now.
     *
     * @param  Actor  $actor
     * @param  Collection<int, Message>  $shown
     */
    public function read(Actor $actor, Collection $shown): void
    {
        $others = $shown->reject(static fn (Message $message): bool => $message->isWrittenBy($actor));

        $this->readMessages($actor, $others);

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
     * Records the actor as a reader of the messages.
     *
     * @param  Actor  $actor
     * @param  Collection<int, Message>  $messages
     */
    public function readMessages(Actor $actor, Collection $messages): void
    {
        foreach ($messages as $message) {
            $message->read($actor);
        }
    }

    /**
     * Adds the answer final words gave to the message with the reply command, as a reply to it; a message the actor
     * already replied to keeps that one reply, and the dropped answer is announced.
     */
    public function addTaggedReply(Actor $actor, Message $target, CreateMessageData $data): Message
    {
        foreach ($target->firstRepliesBy($actor) as $reply) {
            $this->raise(new TaggedReplyDropped($this->id, $target->id, $target->number, $actor->getKey()));

            return $reply;
        }

        return $this->addMessage($actor, Some::create($target), None::create(), $data);
    }

    /**
     * Adds the reply a run's turn ended with, once per turn: it answers the questions the turn was shown, the newest
     * one being the message it replies to, or else the given message. A turn that must answer a question and was shown
     * none writes nothing, and a turn that wrote its reply already gives that one back.
     *
     * @param  Actor  $actor
     * @param  DriverRun  $run
     * @param  Option<Message>  $repliesTo
     * @param  Option<TurnReply>  $turn  none for a reply of no known turn, which answers only the given message
     * @param  CreateMessageData  $data
     * @return Option<Message>
     */
    public function addTurnReply(
        Actor $actor,
        DriverRun $run,
        Option $repliesTo,
        Option $turn,
        CreateMessageData $data,
    ): Option {
        foreach ($turn as $reply) {
            $written = $this->firstMessagesOfTurn($actor, $reply->turnId);

            if ($written->isDefined()) {
                return $written;
            }

            return $this->replyToTurn($actor, $reply, $repliesTo, $data);
        }

        $message = $this->addMessage($actor, $repliesTo, $turn, $data);

        $this->raise(new TurnReplyWritten($this->id, RunOrigin::of($run), $message->id, []));

        return Some::create($message);
    }

    /**
     * Adds a message of a member, replying to another one or not, with the files sent with it stored and attached as
     * its uploads; a message written on its own that replies to another answers that one for its writer.
     *
     * @param  Actor  $actor
     * @param  Option<Message>  $repliesTo
     * @param  Option<TurnReply>  $turn  the turn the message ends; none for a message written on its own
     * @param  CreateMessageData  $data
     * @return Message
     */
    public function addMessage(Actor $actor, Option $repliesTo, Option $turn, CreateMessageData $data): Message
    {
        $uploads = [];

        foreach ($data->files as $file) {
            $uploads[] = $this->createUpload($actor, CreateUploadData::from(['file' => $file]));
        }

        $message = $this->createMessage($actor, $repliesTo, $turn, $data);

        foreach ($uploads as $upload) {
            $upload->assignMessage($message);
        }

        $deliberateTarget = $repliesTo->filter(static fn (): bool => $turn->isEmpty());

        foreach ($deliberateTarget as $target) {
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
     * The reactions given to these messages.
     *
     * @param  list<string>  $messageIds
     * @return HasManyThrough<MessageReaction, Message, $this>
     */
    public function reactionsOfMessages(array $messageIds): HasManyThrough
    {
        return $this->reactions()->forMessages($messageIds);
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
     * The message of this number in the inbox.
     *
     * @param  int  $number
     * @return HasMany<Message, $this>
     */
    public function messagesNumbered(int $number): HasMany
    {
        return $this->messages()->numbered($number);
    }

    /**
     * The messages the actor wrote as the reply that ended the turn.
     *
     * @param  Actor  $actor
     * @param  string  $turnId
     * @return HasMany<Message, $this>
     */
    public function messagesOfTurn(Actor $actor, string $turnId): HasMany
    {
        return $this->messages()->forActor($actor)->forTurn($turnId);
    }

    /**
     * The messages shown to the actor in the turn that it has not answered yet, the oldest first.
     *
     * @param  Actor  $actor
     * @param  TurnPresentation  $presentation
     * @return HasMany<Message, $this>
     */
    public function questionsShownIn(Actor $actor, TurnPresentation $presentation): HasMany
    {
        return $this->messages()->unansweredShownIn($actor, $presentation)->oldestFirst();
    }

    /**
     * The last messages, at most the limit, the last first.
     *
     * @param  int  $limit
     * @return HasMany<Message, $this>
     */
    public function lastMessages(int $limit): HasMany
    {
        return $this->messages()->lastUpTo($limit);
    }

    /**
     * The messages nearest before the position, at most the limit, the last first.
     *
     * @param  ChronologicalPosition  $position
     * @param  int  $limit
     * @return HasMany<Message, $this>
     */
    public function messagesBefore(ChronologicalPosition $position, int $limit): HasMany
    {
        return $this->messages()->nearestBefore($position, $limit);
    }

    /**
     * The first messages, at most the limit, the first first.
     *
     * @param  int  $limit
     * @return HasMany<Message, $this>
     */
    public function firstMessages(int $limit): HasMany
    {
        return $this->messages()->firstUpTo($limit);
    }

    /**
     * The messages nearest after the position, at most the limit, the first first.
     *
     * @param  ChronologicalPosition  $position
     * @param  int  $limit
     * @return HasMany<Message, $this>
     */
    public function messagesAfter(ChronologicalPosition $position, int $limit): HasMany
    {
        return $this->messages()->nearestAfter($position, $limit);
    }

    /**
     * The messages of the inbox, the newest first.
     *
     * @return HasMany<Message, $this>
     */
    public function newestMessages(): HasMany
    {
        return $this->messages()->newestFirst();
    }

    /**
     * The newest messages the actor wrote or has read, at most the limit.
     *
     * @param  Actor  $reader
     * @param  int  $limit
     * @return HasMany<Message, $this>
     */
    public function messagesReadBy(Actor $reader, int $limit): HasMany
    {
        return $this->newestMessages()->readBy($reader)->limit($limit);
    }

    /**
     * The newest messages the actor wrote or has read after the time, at most the limit.
     *
     * @param  Actor  $reader
     * @param  CarbonInterface  $since
     * @param  int  $limit
     * @return HasMany<Message, $this>
     */
    public function messagesReadBySince(Actor $reader, CarbonInterface $since, int $limit): HasMany
    {
        return $this->newestMessages()->readBy($reader)->writtenSince($since)->limit($limit);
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
     * The messages that wait for the actor: written by another actor since it joined, and not read by it, oldest first.
     *
     * @param  Actor  $actor
     * @param  Carbon  $joinedAt
     * @return HasMany<Message, $this>
     */
    public function waitingMessages(Actor $actor, Carbon $joinedAt): HasMany
    {
        return $this->unreadMessages($actor)->writtenFrom($joinedAt);
    }

    /**
     * Those of these messages that a member other than the viewer has not read yet.
     *
     * @param  Actor  $viewer
     * @param  list<string>  $ids
     * @return HasMany<Message, $this>
     */
    public function messagesAwaitingReaders(Actor $viewer, array $ids): HasMany
    {
        return $this->messages()->whereKey($ids)->unreadByOthersThan($viewer);
    }

    /**
     * The replies another actor than the viewer wrote to these messages.
     *
     * @param  Actor  $viewer
     * @param  list<string>  $ids
     * @return HasMany<Message, $this>
     */
    public function receivedReplies(Actor $viewer, array $ids): HasMany
    {
        return $this->messages()->replyingTo($ids)->writtenByOthersThan($viewer);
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

    /**
     * The files given with these messages.
     *
     * @param  list<string>  $messageIds
     * @return HasMany<Upload, $this>
     */
    public function uploadsOfMessages(array $messageIds): HasMany
    {
        return $this->uploads()->forMessages($messageIds);
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the actor is a member of the inbox.
     */
    public function hasMember(Actor $actor): bool
    {
        return $this->hasMembershipsOf($actor);
    }

    // ----------[ Getters ]----------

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
     * Refuses to record that messages were shown to an actor in another actor's run.
     */
    private function assertPresentedTo(Actor $actor, TurnPresentation $presentation): void
    {
        if ($presentation->origin->actorId !== $actor->getKey()) {
            throw InboxRefused::presentedToAnother();
        }
    }

    /**
     * Fails unless the actor is a member of the inbox.
     */
    public function assertMember(Actor $actor): void
    {
        if (! $this->hasMember($actor)) {
            throw InboxRefused::notMember($this->id, $actor->getKey());
        }
    }

    /**
     * Fails when the actor is a member of the inbox already.
     */
    private function assertNotMember(Actor $actor): void
    {
        if ($this->hasMember($actor)) {
            throw InboxRefused::alreadyMember($this->id, $actor->getKey());
        }
    }

    // ----------[ Internals ]----------

    /**
     * Whether it is shown.
     */
    private function isShown(Actor $actor, string $messageId): bool
    {
        return $this->hasMember($actor) && $this->hasMessage($messageId);
    }

    /**
     * Writes the turn's reply to the questions it was shown and records it as their answer; none when it must answer a
     * question and was shown none.
     *
     * @param  Actor  $actor
     * @param  Option<Message>  $repliesTo
     * @param  TurnReply  $reply
     * @param  CreateMessageData  $data
     * @return Option<Message>
     */
    private function replyToTurn(Actor $actor, TurnReply $reply, Option $repliesTo, CreateMessageData $data): Option
    {
        $presentation = $reply->presentation();
        $covered = $this->getQuestionsShownIn($actor, $presentation);

        if ($reply->requiresQuestion && $covered->isEmpty()) {
            return None::create();
        }

        $target = Option::fromValue($covered->last())->orElse($repliesTo);
        $message = $this->addMessage($actor, $target, Some::create($reply), $data);

        foreach ($covered as $question) {
            $question->receiptOf($actor)->replyWith($message);
        }

        $coveredIds = array_values(array_map(strval(...), $covered->modelKeys()));

        $this->raise(new TurnReplyWritten(
            $this->id,
            $reply->origin,
            $message->id,
            $coveredIds,
            Some::create($reply->turnId),
        ));

        return Some::create($message);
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
        $query->whereHas('members', static fn (Builder $members) => $members->where('actor_id', $actor->getKey()));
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
            ->where('actor_id', $actor->getKey())
            ->where('is_hidden', false));
    }

    /**
     * Limits the query to the inbox that holds the upload.
     *
     * @param  Builder<self>  $query
     * @param  string  $uploadId
     */
    #[Scope]
    protected function holdingUpload(Builder $query, string $uploadId): void
    {
        $query->whereHas('uploads', static fn (Builder $uploads) => $uploads->whereKey($uploadId));
    }

    /**
     * Limits the query to the inbox that holds the message.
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
