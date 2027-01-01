<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorOriginReader;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\PageViewerReader;
use App\Engine\Bus\Data\ChainData;
use App\Engine\Bus\Data\EventRouteData;
use App\Engine\Domains\Attributes\SequenceNumber;
use App\Engine\Domains\ChildModel;
use App\Engine\Domains\Concerns\HasChronologicalOrder;
use App\Engine\Domains\Concerns\MatchesNumber;
use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Domains\Contracts\ApiRecordProvider;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Engine\Search\Attributes\WrittenBy;
use App\Engine\Search\Contracts\SearchedPart;
use App\Engine\Search\Dto\SearchPart;
use App\Engine\Sessions\Models\DriverRun;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Data\MessageReactionData;
use Domain\Core\Inboxes\Data\UpdateMessageData;
use Domain\Core\Inboxes\Dto\MessageOrigin;
use Domain\Core\Inboxes\Enums\MessageGuarding;
use Domain\Core\Inboxes\Enums\Reaction;
use Domain\Core\Inboxes\Events\BulkDeliveryChanged;
use Domain\Core\Inboxes\Events\MessageCreated;
use Domain\Core\Inboxes\Events\MessageDeleted;
use Domain\Core\Inboxes\Events\MessageGrown;
use Domain\Core\Inboxes\Events\MessageReactionAdded;
use Domain\Core\Inboxes\Events\MessageReactionRemoved;
use Domain\Core\Inboxes\Events\MessageRead;
use Domain\Core\Inboxes\Events\MessageReaderRemoved;
use Domain\Core\Inboxes\Events\MessageReopened;
use Domain\Core\Inboxes\Events\MessageRepeated;
use Domain\Core\Inboxes\Events\MessageTakenOver;
use Domain\Core\Inboxes\Events\MessageUpdated;
use Domain\Core\Inboxes\Models\Concerns\Api\MessageRelationApi;
use Domain\Core\Inboxes\Models\Concerns\BelongsToInbox;
use Domain\Core\Inboxes\Replies\ImportantTag;
use Domain\Core\Inboxes\Resources\MessageResource;
use Domain\Core\Inboxes\Support\AgentMessageGate;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Query;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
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
 * @property int $version
 * @property bool $requests_answer
 * @property string|null $send_key
 * @property int $send_revision
 * @property ClearableOption<ChainData> $chain
 * @property array<array-key, mixed>|null $work_subjects
 * @property ClearableOption<string> $bulk_id
 * @property ClearableOption<string> $written_for_actor_id
 * @property bool $is_important
 * @property bool $is_narration
 * @property bool $is_from_page
 * @property list<string> $seen_ids
 * @property list<string> $turn_ids
 * @property-read Collection<int, AwaitedReader> $awaitedReaders
 * @property-read int $awaited_readers_count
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
 *
 * @method static \App\Engine\Domains\ModelQuery<static> addressedTo(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> answering(string $messageId)
 * @method static \App\Engine\Domains\ModelQuery<static> answeringAny(list<string> $messageIds)
 * @method static \App\Engine\Domains\ModelQuery<static> awaitingAnswer(\App\Engine\Actors\Contracts\Actor $writer)
 * @method static \App\Engine\Domains\ModelQuery<static> calledImportant()
 * @method static \App\Engine\Domains\ModelQuery<static> causedAndReadSince(\App\Engine\Actors\Contracts\Actor $actor, \Carbon\CarbonInterface $since)
 * @method static \App\Engine\Domains\ModelQuery<static> changedSince(\Carbon\CarbonInterface $time)
 * @method static \App\Engine\Domains\ModelQuery<static> closingMessageOf(string $column)
 * @method static \App\Engine\Domains\ModelQuery<static> containingWords(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> firstUpTo(int $limit)
 * @method static \App\Engine\Domains\ModelQuery<static> followingUp()
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> fromPage()
 * @method static \App\Engine\Domains\ModelQuery<static> holdingTerms(list<string> $attributes, \App\Engine\Search\Dto\SearchTerms $terms)
 * @method static \App\Engine\Domains\ModelQuery<static> holdingWordsIn(list<string> $attributes, string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> inInbox(string|list<string> $inboxId)
 * @method static \App\Engine\Domains\ModelQuery<static> inInboxOf(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> lastUpTo(int $limit)
 * @method static \App\Engine\Domains\ModelQuery<static> meantFor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> namedFirst(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> narration()
 * @method static \App\Engine\Domains\ModelQuery<static> nearestAfter(\App\Engine\Domains\ChronologicalPosition $after, int $limit)
 * @method static \App\Engine\Domains\ModelQuery<static> nearestBefore(\App\Engine\Domains\ChronologicalPosition $before, int $limit)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> newestSeenPerInboxOf(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> newestUnreadPerReader(string $inboxId, list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> notReplying()
 * @method static \App\Engine\Domains\ModelQuery<static> oldestFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> readBy(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> readSinceBy(\App\Engine\Actors\Contracts\Actor $actor, \Carbon\CarbonInterface $time)
 * @method static \App\Engine\Domains\ModelQuery<static> replying()
 * @method static \App\Engine\Domains\ModelQuery<static> requestingReplyFrom(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> sentAs(string $actorId, string $key)
 * @method static \App\Engine\Domains\ModelQuery<static> unreadBy(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> unreadByInboxReaders(array<string, string> $readerIdsByInboxId)
 * @method static \App\Engine\Domains\ModelQuery<static> withDelivery(\App\Engine\Actors\Contracts\Actor $viewer)
 * @method static \App\Engine\Domains\ModelQuery<static> withNumber(int $number)
 * @method static \App\Engine\Domains\ModelQuery<static> withoutNarration()
 * @method static \App\Engine\Domains\ModelQuery<static> writtenAfter(\App\Engine\Domains\ChronologicalPosition $after)
 * @method static \App\Engine\Domains\ModelQuery<static> writtenBefore(\App\Engine\Domains\ChronologicalPosition $before)
 * @method static \App\Engine\Domains\ModelQuery<static> writtenByColumn(string $column)
 * @method static \App\Engine\Domains\ModelQuery<static> writtenByOthersThan(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> writtenFrom(\Carbon\CarbonInterface $start)
 * @method static \App\Engine\Domains\ModelQuery<static> writtenSince(\Carbon\CarbonInterface $since)
 * @method static \App\Engine\Domains\ModelQuery<static> writtenWith(string $actorId, string $text)
 *
 * @mixin \Eloquent
 */
#[Table('messages')]
#[SequenceNumber('number')]
#[WrittenBy]
final class Message extends ChildModel implements ApiRecordProvider, SearchedPart
{
    use BelongsToInbox;
    use BelongsToOneActor;
    use HasChronologicalOrder;
    use MatchesNumber;
    use MatchesWords;

    protected const string WORDS_COLUMN = 'body';

    use MessageRelationApi;

    /**
     * Keeps the order of messages that are written within one second.
     */
    protected $dateFormat = 'Y-m-d H:i:s.u';

    /**
     * @var array<string, bool|int|string>
     */
    protected $attributes = [
        'version' => 1,
        'requests_answer' => false,
        'is_important' => false,
        'is_narration' => false,
        'is_from_page' => false,
        'seen_ids' => '[]',
        'turn_ids' => '[]',
    ];

    /**
     * The name and version the browser of the writer gave the message, the chain of automations it comes from and what
     * its writer worked for are internal to the domain.
     *
     * @var list<string>
     */
    protected $hidden = ['send_key', 'send_revision', 'chain', 'work_subjects'];

    /**
     * @column seen_ids list<string>
     * @column turn_ids list<string>
     *
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'replies_to_message_id' => ClearableOption::class,
            'chain' => ClearableOption::asCast(ChainData::class),
            'work_subjects' => 'array',
            'replies_by_others_count' => 'integer',
            'awaited_readers_count' => 'integer',
            'version' => 'integer',
            'requests_answer' => 'boolean',
            'bulk_id' => ClearableOption::class,
            'written_for_actor_id' => ClearableOption::class,
            'is_important' => 'boolean',
            'is_narration' => 'boolean',
            'is_from_page' => 'boolean',
            'seen_ids' => 'array',
            'turn_ids' => 'array',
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
     * @param  CreateMessageData  $data
     * @param  MessageOrigin  $origin
     * @return self
     */
    public static function create(
        Inbox $inbox,
        Actor $actor,
        Option $repliesTo,
        CreateMessageData $data,
        MessageOrigin $origin = new MessageOrigin(),
    ): self {
        $message = new self();

        $message->setActor($actor);

        $message->setInbox($inbox);
        $message->setRepliesToMessage($repliesTo);

        $message->fillFromData($data);
        $message->takeImportantTag();

        $message->chain = $origin->chain;
        $message->bulk_id = $origin->bulkId;
        $message->written_for_actor_id = $origin->writtenForActorId;

        $isNarrationByAgent = $origin->isNarration && app(AgentMessageGate::class)->isAgent($actor->actorId());

        $message->is_narration = $isNarrationByAgent && ! $message->is_important;
        $message->is_from_page = $origin->isFromPage && ! app(AgentMessageGate::class)->isAgent($actor->actorId());

        if ($message->is_from_page) {
            $message->seen_ids = $origin->seenIds;
        }

        $message->turn_ids = $origin->turnIds;

        foreach ($origin->number as $number) {
            $message->number = $number;
        }

        if ($origin->workSubjects !== []) {
            $message->work_subjects = $origin->workSubjects;
        }

        foreach ($origin->sendKey as $key) {
            $message->send_key = $key;
            $message->send_revision = $origin->revision;
        }

        foreach ($origin->writtenAt as $moment) {
            $message->created_at = Carbon::instance($moment);
        }

        $message->save();

        Upload::keepNamedIn($message->body);

        $message->awaitReaders($inbox->memberActorIds());

        $writerId = $actor->actorId();
        $repliesToMessageId = $repliesTo->map(self::idOf(...));

        $message->raise(new MessageCreated(
            $inbox->id,
            $message->id,
            $message->number,
            $writerId,
            $inbox->memberActorIds(),
            $message->body,
            self::isViewer($writerId),
            $repliesToMessageId,
            $message->is_narration,
            app(CurrentActor::class)->isStandingIn(),
            $origin->bulkId,
        ));

        foreach ($repliesTo as $answered) {
            $answered->raiseBulkDelivery();
        }

        return $message;
    }

    // ----------[ Mutations ]----------

    /**
     * Changes the message body; another text is a new version, which nobody who was shown the one before has read.
     */
    public function updateWith(UpdateMessageData $data, MessageGuarding $guarding = MessageGuarding::Answered): void
    {
        $this->fillFromData($data);
        $this->takeImportantTag();

        $this->assertMayBeWorded($guarding);

        if ($this->isDirty('body')) {
            $this->version++;

            $this->readers()->delete();
        }

        $isNewVersion = $this->isDirty('version');

        $this->save();

        Upload::keepNamedIn($this->body);

        $memberActorIds = $this->root->memberActorIds();

        if ($isNewVersion) {
            $this->awaitReaders($memberActorIds);

            $this->raiseBulkDelivery();
        }

        $isByViewer = self::isViewer($this->actor_id);

        $this->raise(new MessageUpdated($this->inbox_id, $this->id, $this->actor_id, $memberActorIds, $isByViewer));
    }

    /**
     * Lets the message stand for the same words written again: it answers what they answer and keeps what they ask for.
     *
     * @param  CreateMessageData  $data
     * @param  MessageOrigin  $origin
     * @param  Option<Message>  $repliesTo
     * @return void
     */
    public function takeOver(CreateMessageData $data, MessageOrigin $origin, Option $repliesTo = new None()): void
    {
        if ($this->replies_to_message_id->isEmpty()) {
            $this->setRepliesToMessage($repliesTo);
        }

        if ($this->written_for_actor_id->isEmpty()) {
            $this->written_for_actor_id = $origin->writtenForActorId;
        }

        $this->requests_answer = $this->requests_answer || $data->requestsAnswer;
        $this->is_important = $this->is_important || new ImportantTag()->isIn($data->body);

        // A text that is still being written grows the message that stands for it.
        foreach ($origin->sendKey as $key) {
            if ($this->send_key !== null) {
                continue;
            }

            $this->send_key = $key;
            $this->send_revision = $origin->revision;
        }

        $isChanged = $this->isDirty(['replies_to_message_id', 'requests_answer', 'is_important']);

        $this->save();

        if ($isChanged) {
            $memberActorIds = $this->root->memberActorIds();
            $isByViewer = self::isViewer($this->actor_id);

            $this->raise(new MessageTakenOver($this->inbox_id, $this->id, $this->actor_id, $memberActorIds, $isByViewer));

            foreach ($repliesTo as $answered) {
                $answered->raiseBulkDelivery();
            }
        }

        $this->raise(new MessageRepeated($this->inbox_id, $this->id, $this->actor_id));
    }

    /**
     * Gives the message the rest of a text that was still being written when its start was kept, which is no change of it.
     * An older or the same revision changes nothing.
     */
    public function growWith(
        UpdateMessageData $data,
        int $revision,
        MessageGuarding $guarding = MessageGuarding::Noticed,
    ): void {
        if ($revision <= $this->send_revision) {
            return;
        }

        $this->fillFromData($data);
        $this->takeImportantTag();

        $this->assertMayBeWorded($guarding);

        $this->send_revision = $revision;

        // Narration that grew to call itself important is for whoever reads along.
        $isNowImportant = $this->isImportantNarration();

        if ($isNowImportant) {
            $this->is_narration = false;
        }

        $this->save();

        Upload::keepNamedIn($this->body);

        $memberActorIds = $this->root->memberActorIds();

        if ($isNowImportant) {
            $this->awaitReaders($memberActorIds);
        }

        $isByViewer = self::isViewer($this->actor_id);

        $this->raise(new MessageGrown($this->inbox_id, $this->id, $this->actor_id, $memberActorIds, $isByViewer));
    }

    /**
     * Gives the message the words of a newer version its browser sent under its key; an older or the same version
     * changes nothing.
     */
    public function reviseFromBrowser(
        UpdateMessageData $data,
        int $revision,
        MessageGuarding $guarding = MessageGuarding::Noticed,
    ): void {
        if ($revision <= $this->send_revision) {
            return;
        }

        $this->send_revision = $revision;

        $this->updateWith($data, $guarding);
    }

    /**
     * Removes the message; its readers and uploads go with it through their cascading keys, and the message it replies
     * to counts as changed, as its answer is gone.
     */
    #[Override]
    public function delete(): bool
    {
        $inboxId = $this->inbox_id;
        $messageId = $this->id;
        $memberActorIds = $this->root->memberActorIds();

        $storedPaths = $this->uploads()->pluck('stored_path')->map(strval(...))->values()->all();

        Upload::deleteFilesOnceUnused($storedPaths);

        $deleted = (bool) parent::delete();

        foreach ($this->repliedMessage() as $replied) {
            $replied->touch();

            $replied->raiseBulkDelivery();
        }

        $this->raise(new MessageDeleted($inboxId, $messageId, $memberActorIds));

        return $deleted;
    }

    /**
     * Records that the actor opened the message, for the first time or once more.
     */
    public function read(Actor $actor): void
    {
        $this->receiptOf($actor);

        if ($this->isReadBy($actor)) {
            $this->raiseReopened($actor->actorId());

            return;
        }

        $this->createReader($actor);

        $this->awaitedReaders()->forActor($actor)->delete();

        $viewerIds = new PageViewerReader()->idsAmong([$this->actor_id, $actor->actorId()]);

        $this->raise($this->readEventOf($actor, $viewerIds));

        $this->raiseBulkDelivery();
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
        $writerIds = $messages->pluck('actor_id')->unique()->values()->all();
        $viewerIds = new PageViewerReader()->idsAmong([...$writerIds, $actor->actorId()]);
        $readers = [];
        $receipts = [];

        foreach ($messages as $message) {
            $reader = [
                'message_id' => $message->id,
                'actor_id' => $actor->actorId(),
            ];

            $readers[] = $reader;

            $receipts[] = [
                ...$reader,
                'first_read_at' => Carbon::now(),
            ];

            $message->raise($message->readEventOf($actor, $viewerIds));

            $message->raiseBulkDelivery();
        }

        new MessageReader()->newQuery()->fillAndInsert($readers);

        new AwaitedReader()->newQuery()->forActor($actor)->whereIn('message_id', $messages->modelKeys())->delete();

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

        $this->awaitReaders([$actor->actorId()]);

        $this->touch();

        $viewerIds = new PageViewerReader()->idsAmong([$this->actor_id, $actor->actorId()]);

        $isShown = $this->showsReaders($viewerIds);
        $isCounted = in_array($actor->actorId(), $viewerIds, true);

        $this->raise(new MessageReaderRemoved($this->inbox_id, $this->id, $actor->actorId(), $isShown, $isCounted));

        $this->raiseBulkDelivery();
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

        $event = new MessageReactionAdded(
            $this->inbox_id,
            $this->id,
            $actor->actorId(),
            $data->reaction,
            $this->actor_id,
        );

        $this->raise($event);
    }

    /**
     * Takes the actor's reaction from the message; a reaction the actor never gave changes nothing.
     */
    public function removeReaction(Actor $actor, MessageReactionData $data): void
    {
        $removed = $this->reactionsFrom($actor, $data->reaction)->delete();

        if ($removed > 0) {
            $this->touch();

            $this->raise(new MessageReactionRemoved($this->inbox_id, $this->id, $actor->actorId(), $data->reaction));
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
     * The members who still have to read the message.
     *
     * @return HasMany<AwaitedReader, $this>
     */
    public function awaitedReaders(): HasMany
    {
        return $this->hasMany(AwaitedReader::class);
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
     * What became of the message for each member it was sent to.
     *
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
     * The replies the actor wrote to the message since the run began.
     *
     * @param  Actor  $actor
     * @param  DriverRun  $run
     * @return HasMany<Message, $this>
     */
    public function repliesOfRun(Actor $actor, DriverRun $run): HasMany
    {
        return $this->repliesBy($actor)->writtenFrom($run->created_at);
    }

    /**
     * What became of the message for the actor.
     *
     * @param  Actor  $actor
     * @return HasMany<MessageReceipt, $this>
     */
    public function receiptsOf(Actor $actor): HasMany
    {
        return $this->receipts()->forActor($actor);
    }

    /**
     * The message's uploads, in the order they were sent.
     *
     * @return HasMany<Upload, $this>
     */
    public function uploads(): HasMany
    {
        return $this->hasMany(Upload::class)->oldest('id');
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

    // ----------[ Predicates ]----------

    /**
     * Whether it only closes the message it answers, such as with a thank-you: that is an answer itself, and neither of
     * the two requests one.
     */
    public function closes(self $replied): bool
    {
        return ! $this->requests_answer
            && ! $replied->requests_answer
            && $replied->replies_to_message_id->isDefined();
    }

    /**
     * Whether the actor answered the message before the turn that was given this message.
     *
     * @param  Actor  $actor
     * @param  Option<Message>  $given
     * @return bool
     */
    public function isSettledBefore(Actor $actor, Option $given = new None()): bool
    {
        return $this->hasRepliesBy($actor) && $given->filter($this->is(...))->isEmpty();
    }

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
        return $this->actor_id === $actor->actorId();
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
     * {@inheritDoc}
     */
    #[Override]
    public function searchPart(): SearchPart
    {
        $writtenAt = CarbonImmutable::instance($this->created_at);

        return new SearchPart($this->id, $this->number, $this->actor_id, $writtenAt);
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
     * The message as the facts others may read of it.
     */
    public function asRoute(string $originalBody): EventRouteData
    {
        return EventRouteData::from([
            'key' => RecordReference::to(self::class, $this->id)->toText(),
            'place' => RecordReference::to(Inbox::class, $this->inbox_id)->toText(),
            'actorId' => $this->actor_id,
            'happenedAt' => $this->created_at->toImmutable(),
            'text' => $originalBody,
            'chain' => $this->chain,
        ]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): MessageResource
    {
        return MessageResource::from($this);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses other words that a guard does not let the writer say here; the journal's own words are never asked about.
     */
    private function assertMayBeWorded(MessageGuarding $guarding): void
    {
        if ($guarding === MessageGuarding::JournalWords || ! $this->isDirty('body')) {
            return;
        }

        $isAnswered = $guarding === MessageGuarding::Answered;

        app(AgentMessageGate::class)->assertMayWrite($this->actor_id, $this->inbox_id, $this->body, $isAnswered);
    }

    /**
     * Whether the message says these words, however they are spaced.
     */
    public function says(string $words): bool
    {
        return self::spacedOnce(new ImportantTag()->without($words)) === self::spacedOnce($this->body);
    }

    /**
     * Whether this message may be the answer to the given one: not when it answers another.
     *
     * @param  Option<self>  $repliesTo
     * @return bool
     */
    public function mayStandFor(Option $repliesTo = new None()): bool
    {
        return $this->replies_to_message_id->isEmpty()
            || $repliesTo->isEmpty()
            || $this->replies_to_message_id->isSameAs($repliesTo->map(self::idOf(...)));
    }

    // ----------[ Internals ]----------

    /**
     * Records that the actor opened the message once more, naming it apart when the words came from outside.
     */
    private function raiseReopened(string $readerId): void
    {
        $isFromOutside = app(ActorOriginReader::class)->originsOf([$this->actor_id]) !== [];
        $outsideWordsReaderIds = $isFromOutside ? [$readerId] : [];

        $this->raise(new MessageReopened($this->inbox_id, $this->id, $readerId, $outsideWordsReaderIds));
    }

    /**
     * Whether the narration calls itself important.
     */
    private function isImportantNarration(): bool
    {
        return $this->is_narration && $this->is_important;
    }

    /**
     * The words with each run of spaces and line ends as one space.
     */
    private static function spacedOnce(string $words): string
    {
        return Str::squish($words);
    }

    /**
     * Keeps that an agent called its text important, and takes the tag that says so out of it.
     */
    private function takeImportantTag(): void
    {
        $tag = new ImportantTag();

        if ($tag->isIn($this->body) && app(AgentMessageGate::class)->isAgent($this->actor_id)) {
            $this->body = $tag->without($this->body);
            $this->is_important = true;
        }
    }

    /**
     * Notes which of the actors still have to read the message: the members who were there when it was written, but for its
     * writer, and nobody for narration.
     *
     * @param  list<string>  $actorIds
     */
    private function awaitReaders(array $actorIds): void
    {
        if ($this->is_narration) {
            return;
        }

        $awaited = $this->root->members
            ->whereIn('actor_id', array_diff($actorIds, [$this->actor_id]))
            ->filter($this->isWrittenSinceJoinedBy(...));

        AwaitedReader::createFor($this, $awaited->pluck('actor_id')->values()->all());
    }

    /**
     * Whether the member was in the inbox when the message was written.
     */
    private function isWrittenSinceJoinedBy(InboxMember $member): bool
    {
        // An older message keeps whole seconds, so one sent in the second of the joining counts as sent after it.
        return $member->created_at->startOfSecond()->lessThanOrEqualTo($this->created_at);
    }

    /**
     * Whether the actor looks at pages.
     */
    private static function isViewer(string $actorId): bool
    {
        return new PageViewerReader()->idsAmong([$actorId]) !== [];
    }

    /**
     * That the actor read the message for the first time.
     *
     * @param  Actor  $reader
     * @param  list<string>  $viewerIds  those of the reader and the writer that look at pages
     * @return MessageRead
     */
    private function readEventOf(Actor $reader, array $viewerIds): MessageRead
    {
        $isShown = $this->showsReaders($viewerIds);
        $isCounted = in_array($reader->actorId(), $viewerIds, true);

        return new MessageRead($this->inbox_id, $this->id, $reader->actorId(), $isShown, $isCounted);
    }

    /**
     * Says that the message came further or has to be read again, when it is one of several that were sent together.
     */
    private function raiseBulkDelivery(): void
    {
        foreach ($this->bulk_id as $bulkId) {
            $this->raise(new BulkDeliveryChanged($bulkId, $this->id));
        }
    }

    /**
     * Whether its chat shows that the message was read: to a writer who looks at pages, or as a reply that was new.
     *
     * @param  list<string>  $viewerIds  those of the reader and the writer that look at pages
     * @return bool
     */
    private function showsReaders(array $viewerIds): bool
    {
        return $this->replies_to_message_id->isDefined() || in_array($this->actor_id, $viewerIds, true);
    }

    /**
     * The id of the message.
     */
    private static function idOf(self $message): string
    {
        return $message->id;
    }

    /**
     * Limits the quoted messages to those the actor wrote.
     *
     * @param  Builder<self>  $quoted
     * @param  Actor  $actor
     * @return Builder<self>
     */
    private static function writtenBy(Builder $quoted, Actor $actor): Builder
    {
        return $quoted->forActor($actor);
    }

    /**
     * Keeps the replies to the actor that request one back.
     *
     * @param  Builder<self>  $replies
     * @param  Actor  $actor
     * @return Builder<self>
     */
    private static function repliesRequestedFrom(Builder $replies, Actor $actor): Builder
    {
        return $replies->requestingReplyFrom($actor);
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
     * Keeps those other than the viewer who still have to read the message.
     *
     * @param  Builder<AwaitedReader>  $readers
     * @param  Actor  $viewer
     * @return Builder<AwaitedReader>
     */
    private static function apartFrom(Builder $readers, Actor $viewer): Builder
    {
        return $readers->whereNot('actor_id', $viewer->actorId());
    }

    /**
     * The messages of the actor whose answer starts a turn.
     *
     * @param  Builder<self>  $query
     * @param  Actor  $actor
     * @return Builder<self>
     */
    private static function replyTargetsOf(Builder $query, Actor $actor): Builder
    {
        return $query->forActor($actor)->where(
            static fn (Builder $message): Builder => $message->notReplying()->orWhere('requests_answer', true),
        );
    }

    /**
     * Keeps the rows made at the time or after it.
     *
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $records
     * @param  CarbonInterface  $time
     * @return Builder<TModel>
     */
    private static function createdFrom(Builder $records, CarbonInterface $time): Builder
    {
        return $records->where($records->qualifyColumn('created_at'), '>=', $time);
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps the messages that changed at the time or after it: their words, a reader, a reaction or a reply came then.
     * Taking a reader or a reaction away changes the message itself.
     *
     * @param  Builder<self>  $query
     * @param  CarbonInterface  $time
     */
    #[Scope]
    protected function changedSince(Builder $query, CarbonInterface $time): void
    {
        $updatedAt = $this->qualifyColumn('updated_at');

        $query->where(static fn (Builder $changed): Builder => $changed
            ->where($updatedAt, '>=', $time)
            ->orWhereHas('readers', self::createdFrom(?, $time))
            ->orWhereHas('reactions', self::createdFrom(?, $time))
            ->orWhereHas('replies', self::createdFrom(?, $time)));
    }

    /**
     * Limits the messages to those of the actor that hold the text as it stands.
     *
     * @param  Builder<self>  $query
     * @param  string  $actorId
     * @param  string  $text
     */
    #[Scope]
    protected function writtenWith(Builder $query, string $actorId, string $text): void
    {
        $literal = addcslashes($text, '%_\\');

        $query->where('actor_id', $actorId)->whereLike('body', "%{$literal}%", caseSensitive: true);
    }

    /**
     * Limits the query to the messages that answer the message.
     *
     * @param  Builder<self>  $query
     * @param  string  $messageId
     */
    #[Scope]
    protected function answering(Builder $query, string $messageId): void
    {
        $query->where('replies_to_message_id', $messageId);
    }

    /**
     * Limits the query to the messages that answer one of these.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $messageIds
     */
    #[Scope]
    protected function answeringAny(Builder $query, array $messageIds): void
    {
        $query->whereIn('replies_to_message_id', $messageIds);
    }

    /**
     * Limits the query to the messages that asked for an answer and got no reply from anyone but the writer.
     *
     * @param  Builder<self>  $query
     * @param  Actor  $writer
     */
    #[Scope]
    protected function awaitingAnswer(Builder $query, Actor $writer): void
    {
        $query->where('requests_answer', true)->whereDoesntHave('replies', self::writtenByOthers(?, $writer));
    }

    /**
     * Limits the query to the message the actor's browser sent under the key.
     *
     * @param  Builder<self>  $query
     * @param  string  $actorId
     * @param  string  $key
     */
    #[Scope]
    protected function sentAs(Builder $query, string $actorId, string $key): void
    {
        $query->where('actor_id', $actorId)->where('send_key', $key);
    }

    /**
     * Limits the query to the messages that answer another one.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function replying(Builder $query): void
    {
        $query->whereNotNull('replies_to_message_id');
    }

    /**
     * Limits the messages to those that answer no other message.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function notReplying(Builder $query): void
    {
        $query->whereNull('replies_to_message_id');
    }

    /**
     * Limits the messages to those that answer nothing, answer a message on which the actor wants a reply, or answer
     * any message of the actor and request an answer themselves.
     *
     * @param  Builder<self>  $query
     * @param  Actor  $actor
     */
    #[Scope]
    protected function addressedTo(Builder $query, Actor $actor): void
    {
        $targets = self::replyTargetsOf(?, $actor);
        $requesting = self::repliesRequestedFrom(?, $actor);

        $query->where(
            static fn (Builder $message): Builder => $message
                ->notReplying()
                ->orWhereHas('repliesToMessage', $targets)
                ->orWhere($requesting),
        );
    }

    /**
     * Limits the messages to those the actor has to see for itself: what answers one of its own, and what its writer called
     * important.
     *
     * @param  Builder<self>  $query
     * @param  Actor  $actor
     */
    #[Scope]
    protected function meantFor(Builder $query, Actor $actor): void
    {
        $query->where(static fn (Builder $either): Builder => $either
            ->where('is_important', true)
            ->orWhereHas('repliesToMessage', self::writtenBy(?, $actor)));
    }

    /**
     * Limits the messages to those their writers called important.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function calledImportant(Builder $query): void
    {
        $query->where('is_important', true);
    }

    /**
     * Limits the messages to narration: what an agent wrote on the way, which is addressed to nobody.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function narration(Builder $query): void
    {
        $query->where('is_narration', true);
    }

    /**
     * Limits the messages to those a person typed on a page of the journal.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function fromPage(Builder $query): void
    {
        $query->where('is_from_page', true);
    }

    /**
     * Limits the messages to those written to somebody, which leaves out narration.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withoutNarration(Builder $query): void
    {
        $query->where('is_narration', false);
    }

    /**
     * Limits the messages to the replies to the actor that request one back.
     *
     * @param  Builder<self>  $query
     * @param  Actor  $actor
     */
    #[Scope]
    protected function requestingReplyFrom(Builder $query, Actor $actor): void
    {
        $query->where('requests_answer', true)->whereHas('repliesToMessage', self::writtenBy(?, $actor));
    }

    /**
     * Limits the messages to answers to a requested message or a reply.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function followingUp(Builder $query): void
    {
        $query->whereHas('repliesToMessage', static fn (Builder $quoted): Builder => $quoted
            ->replying()
            ->orWhere('requests_answer', true));
    }

    /**
     * Limits the messages to those whose writer the other table of the query names in the column.
     *
     * @param  Builder<self>  $query
     * @param  string  $column  such as agent_assignments.parent_actor_id
     */
    #[Scope]
    protected function writtenByColumn(Builder $query, string $column): void
    {
        $query->whereColumn($query->qualifyColumn('actor_id'), $column);
    }

    /**
     * Limits the messages to those that only close an answer of the writer the column names, as neither of the two
     * requests one.
     *
     * @param  Builder<self>  $query
     * @param  string  $column
     */
    #[Scope]
    protected function closingMessageOf(Builder $query, string $column): void
    {
        $query->where('messages.requests_answer', false)->where(
            $column,
            '=',
            static fn (Query\Builder $replied): Query\Builder => $replied->from('messages as replied')
                ->select('replied.actor_id')
                ->whereColumn('replied.id', 'messages.replies_to_message_id')
                ->whereNotNull('replied.replies_to_message_id')
                ->where('replied.requests_answer', false),
        );
    }

    /**
     * Limits the messages to those written at the time or after it.
     *
     * @param  Builder<self>  $query
     * @param  CarbonInterface  $start
     */
    #[Scope]
    protected function writtenFrom(Builder $query, CarbonInterface $start): void
    {
        $query->where('created_at', '>=', $start);
    }

    /**
     * Keeps the messages written after the time, also those of the same second.
     *
     * @param  Builder<self>  $query
     * @param  CarbonInterface  $since
     */
    #[Scope]
    protected function writtenSince(Builder $query, CarbonInterface $since): void
    {
        $query->where($this->qualifyColumn('created_at'), '>', $this->fromDateTime($since));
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
     * Keeps the messages the actor read at the time or after it, and not before.
     *
     * @param  Builder<self>  $query
     * @param  Actor  $actor
     * @param  CarbonInterface  $time
     */
    #[Scope]
    protected function readSinceBy(Builder $query, Actor $actor, CarbonInterface $time): void
    {
        $actorId = $actor->actorId();

        $query->whereHas(
            'readers',
            static fn (Builder $readers) => $readers->where('actor_id', $actorId)->where('created_at', '>=', $time),
        );
    }

    /**
     * Keeps of each inbox the actor is in the newest message it wrote or has read since it joined.
     *
     * @param  Builder<self>  $query
     * @param  Actor  $actor
     */
    #[Scope]
    protected function newestSeenPerInboxOf(Builder $query, Actor $actor): void
    {
        $newestSeen = Inbox::query()->onlyNewestSeenMessages($actor);

        $query->fromSub($newestSeen, $this->getTable());
    }

    /**
     * Keeps for each of the actors the newest message of the inbox it has not read.
     *
     * @param  Builder<self>  $query
     * @param  string  $inboxId
     * @param  list<string>  $actorIds
     */
    #[Scope]
    protected function newestUnreadPerReader(Builder $query, string $inboxId, array $actorIds): void
    {
        $newest = new AwaitedReader()->newQuery()
            ->where('inbox_id', $inboxId)
            ->forActorIds($actorIds)
            ->distinct('actor_id')
            ->orderBy('actor_id')
            ->latest()
            ->latest('message_id')
            ->select('message_id');

        $query->whereIn('id', $newest);
    }

    /**
     * Keeps the messages an automation led to that the actor read since the time.
     *
     * @param  Builder<self>  $query
     * @param  Actor  $actor
     * @param  CarbonInterface  $since
     */
    #[Scope]
    protected function causedAndReadSince(Builder $query, Actor $actor, CarbonInterface $since): void
    {
        $query->whereNotNull('chain')->whereHas(
            'readers',
            static fn (Builder $readers) => $readers->forActor($actor)->where('created_at', '>=', $since),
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
        $query->whereNot('actor_id', $actor->actorId());
    }

    /**
     * Adds to each message how far it came to the others: how many replies another actor than the viewer wrote, as
     * replies_by_others_count, and how many members other than the viewer still have to read it, as
     * awaited_readers_count.
     *
     * @param  Builder<self>  $query
     * @param  Actor  $viewer
     */
    #[Scope]
    protected function withDelivery(Builder $query, Actor $viewer): void
    {
        $query->withCount([
            'replies as replies_by_others_count' => self::writtenByOthers(?, $viewer),
            'awaitedReaders' => self::apartFrom(?, $viewer),
        ]);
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
     * Limits the query to the messages the actor has not read: those others wrote since it joined their inbox.
     *
     * @param  Builder<self>  $query
     * @param  Actor  $actor
     */
    #[Scope]
    protected function unreadBy(Builder $query, Actor $actor): void
    {
        $query->whereIn('id', new AwaitedReader()->newQuery()->forActor($actor)->select('message_id'));
    }

    /**
     * Keeps one unread message for the selected reader of each inbox.
     *
     * @param  Builder<self>  $query
     * @param  array<string, string>  $readerIdsByInboxId
     */
    #[Scope]
    protected function unreadByInboxReaders(Builder $query, array $readerIdsByInboxId): void
    {
        $unread = new AwaitedReader()->newQuery()->select('message_id')
            ->whereRaw('awaited_readers.inbox_id = cast(readers.inbox_id as bpchar)')
            ->whereColumn('awaited_readers.actor_id', 'readers.actor_id')
            ->limit(1);

        $pairs = json_encode((object) $readerIdsByInboxId, JSON_THROW_ON_ERROR);

        $matches = DB::query()->fromRaw('jsonb_each_text(?::jsonb) as readers(inbox_id, actor_id)', [$pairs])
            ->joinLateral($unread->toBase(), 'unread')->select('unread.message_id');

        $query->whereIn('id', $matches);
    }
}
