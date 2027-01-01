<?php

declare(strict_types=1);

namespace Domain\Comments\Models;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Concerns\SharedWithItsUser;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\JournalOwners;
use App\Engine\Domains\Attributes\SequenceNumber;
use App\Engine\Domains\Concerns\MatchesNumber;
use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Records\Contracts\HangingRecord;
use App\Engine\Records\RecordReference;
use App\Engine\Search\Attributes\FoundAs;
use App\Engine\Search\Attributes\Searchable;
use App\Engine\Search\Attributes\WrittenBy;
use App\Engine\Search\Contracts\SearchableRecord;
use App\Engine\Search\SearchHit;
use App\Engine\States\Contracts\KnownFrameReader;
use App\Enums\Icon;
use App\Http\Attributes\LeadingActionSignal;
use App\Http\Data\ListPageItemData;
use App\Http\Data\RecordActionsData;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ActionableRecord;
use App\Http\Pages\Contracts\ListedRecord;
use App\Http\Pages\Contracts\ReadableRecord;
use Domain\Comments\Data\CommentActionsData;
use Domain\Comments\Data\CommentListItemData;
use Domain\Comments\Data\CommentReaderData;
use Domain\Comments\Data\CreateCommentData;
use Domain\Comments\Data\UpdateCommentData;
use Domain\Comments\Events\CommentCreated;
use Domain\Comments\Events\CommentDeleted;
use Domain\Comments\Events\CommentEvent;
use Domain\Comments\Events\CommentRead;
use Domain\Comments\Events\CommentReopened;
use Domain\Comments\Events\CommentRepliesMoved;
use Domain\Comments\Events\CommentResolved;
use Domain\Comments\Events\CommentTold;
use Domain\Comments\Events\CommentUpdated;
use Domain\Comments\Exceptions\CommentRefused;
use Domain\Comments\Models\Concerns\Api\CommentRelationApi;
use Domain\Comments\Resources\CommentResource;
use Domain\Comments\States\AnswerCommentsState;
use Domain\Comments\Support\CommentAccess;
use Domain\Comments\Support\CommentTalks;
use Domain\Comments\Support\HiddenRecordReader;
use Domain\Comments\Support\ShownCommentFilter;
use Domain\Core\Inboxes\Attributes\Mentionable;
use Domain\Core\Inboxes\Enums\ColumnMatch;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Override;

/**
 * A remark written on a record of any domain, such as a task or a document. The root of the Comments domain.
 *
 * @property string $id
 * @property string $actor_id
 * @property int $number
 * @property string $text
 * @property string $record
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property ClearableOption<string> $parent_comment_id
 * @property ClearableOption<string> $quote
 * @property bool $is_resolved
 * @property ClearableOption<string> $quote_before
 * @property ClearableOption<string> $quote_after
 * @property ClearableOption<int> $quote_start
 * @property ClearableOption<string> $message_id
 * @property-read Comment|null $parentComment
 * @property-read Collection<int, CommentReceipt> $receipts
 * @property-read int|null $receipts_count
 * @property-read Collection<int, Comment> $replies
 * @property-read int|null $replies_count
 *
 * @method static \App\Engine\Domains\ModelQuery<static> containingWords(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> holdingTerms(list<string> $attributes, \App\Engine\Search\Dto\SearchTerms $terms)
 * @method static \App\Engine\Domains\ModelQuery<static> holdingWordsIn(list<string> $attributes, string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> inTalkOf(self $comment)
 * @method static \App\Engine\Domains\ModelQuery<static> inTalksOf(list<string> $commentIds)
 * @method static \App\Engine\Domains\ModelQuery<static> lastNumbers(int $count)
 * @method static \App\Engine\Domains\ModelQuery<static> namedFirst(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> oldestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> onRecord(string $record)
 * @method static \App\Engine\Domains\ModelQuery<static> onRecords(list<string> $records)
 * @method static \App\Engine\Domains\ModelQuery<static> onRecordsOfType(string $type)
 * @method static \App\Engine\Domains\ModelQuery<static> onTypes(non-empty-list<string> $types)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> replying()
 * @method static \App\Engine\Domains\ModelQuery<static> replyingTo(\Illuminate\Database\Eloquent\Collection<int, self> $comments)
 * @method static \App\Engine\Domains\ModelQuery<static> startingThreads()
 * @method static \App\Engine\Domains\ModelQuery<static> visibleTo(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> withFurthestReceipt()
 * @method static \App\Engine\Domains\ModelQuery<static> withNumber(int $number)
 *
 * @mixin \Eloquent
 */
#[Table('comments')]
#[Searchable('text')]
#[LeadingActionSignal]
#[SequenceNumber('number')]
#[ReloadSignal(CommentEvent::class)]
#[FoundAs(Icon::Reply, 'comments.search.comment')]
#[Mentionable(['comment'], ['number' => ColumnMatch::Number])]
#[WrittenBy]
final class Comment extends RootModel implements
    ActionableRecord,
    HangingRecord,
    ListedRecord,
    ReadableRecord,
    SearchableRecord
{
    use BelongsToOneActor;
    use CommentRelationApi;
    use MatchesNumber;
    use MatchesWords;
    use SharedWithItsUser;

    protected const string WORDS_COLUMN = 'text';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = ['is_resolved' => false];

    /**
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'parent_comment_id' => ClearableOption::class,
            'quote' => ClearableOption::class,
            'quote_before' => ClearableOption::class,
            'quote_after' => ClearableOption::class,
            'quote_start' => ClearableOption::class,
            'message_id' => ClearableOption::class,
            'is_resolved' => 'boolean',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new comment with the next comment number.
     *
     * @param  Actor  $actor
     * @param  CommentAccess  $access  refuses one the actor may not write
     * @param  Option<self>  $repliesTo
     * @param  CreateCommentData  $data
     * @return self
     */
    public static function create(
        Actor $actor,
        CommentAccess $access,
        Option $repliesTo,
        CreateCommentData $data,
    ): self {
        $access->assertFor($actor, $data);

        $comment = new self();

        self::assertOnRecordOfParent($data->record, $repliesTo);

        $comment->fillFromData($data);

        $comment->setActor($actor);

        $comment->parent_comment_id = $repliesTo->map(self::talkStartIdOf(...));
        $comment->record = $repliesTo->map(self::recordOf(...))->getOrElse($data->record);
        $comment->message_id = $repliesTo->map(self::messageIdOf(...))->getOrElse($data->messageId);

        $comment->save();

        $waitingActorIds = $repliesTo->map(self::waitingActorIds(...))->getOrElse([]);

        $comment->raise(
            new CommentCreated(
                $comment->id,
                $comment->number,
                $comment->record,
                $comment->parent_comment_id,
                $waitingActorIds,
            ),
        );

        return $comment;
    }

    // ----------[ Mutations ]----------

    /**
     * Changes the comment's text and record that were given, and resolves or reopens it when that was given and differs.
     */
    public function updateWith(UpdateCommentData $data): void
    {
        $wasResolved = $this->is_resolved;
        $recordBefore = $this->record;

        $this->fillFromData($data, $this->allowedValueOf(...));

        $this->save();
        $this->moveRepliesToRecord();

        $isMoved = $recordBefore !== $this->record;

        $this->raise(new CommentUpdated(
            $this->id,
            $this->number,
            $this->record,
            $this->parent_comment_id,
            Option::when($isMoved, $recordBefore),
        ));

        if ($this->is_resolved === $wasResolved) {
            return;
        }

        if ($this->is_resolved) {
            $this->resolve();

            return;
        }

        $this->reopen();
    }

    /**
     * Marks the comment as dealt with, so it and its replies no longer stand beside the text.
     */
    public function resolve(): void
    {
        $this->is_resolved = true;

        $this->save();

        $waitingActorIds = self::waitingActorIds($this);

        $this->raise(new CommentResolved($this->id, $this->number, $this->record, waitingActorIds: $waitingActorIds));
    }

    /**
     * Marks the comment as not dealt with, so it and its replies stand beside the text again.
     */
    public function reopen(): void
    {
        $this->is_resolved = false;

        $this->save();

        $this->raise(new CommentReopened($this->id, $this->number, $this->record));
    }

    /**
     * Records that the actor is told of the comment, once.
     */
    public function tell(Actor $actor): void
    {
        if ($this->hasReceiptsOf($actor)) {
            return;
        }

        $this->createReceipt($actor);

        $this->raise(new CommentTold($this->id, $this->number, $this->record, $actor->actorId(), $this->actor_id));
    }

    /**
     * Records that the actor read the comment it was notified of.
     */
    public function markReadBy(Actor $actor): void
    {
        foreach ($this->firstReceiptsOf($actor) as $receipt) {
            $receipt->markRead();

            $this->raise(new CommentRead($this->id, $this->number, $this->record, $actor->actorId()));
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function delete(): bool
    {
        $waitingActorIds = self::waitingActorIds($this);
        $deleted = (bool) parent::delete();

        $this->raise(
            new CommentDeleted($this->id, $this->number, $this->record, $this->parent_comment_id, $waitingActorIds),
        );

        return $deleted;
    }

    /**
     * Deletes every comment on the record at once. Who still had to answer one of them is told with the first.
     */
    public static function deleteOnRecord(string $record): void
    {
        $comments = self::query()->onRecord($record)->oldestNumberFirst()->inParts()->collect();
        $waitingActorIds = self::waitingActorIdsFor($comments->values()->all());

        self::query()->onRecord($record)->delete();

        foreach ($comments as $comment) {
            $comment->raise(new CommentDeleted(
                $comment->id,
                $comment->number,
                $record,
                $comment->parent_comment_id,
                $waitingActorIds,
            ));

            $waitingActorIds = [];
        }
    }

    // ----------[ Relations ]----------

    /**
     * The replies to comment of the comment.
     *
     * @return BelongsTo<Comment, $this>
     */
    public function parentComment(): BelongsTo
    {
        return $this->belongsTo(Comment::class);
    }

    /**
     * The comments that answer this one.
     *
     * @return HasMany<Comment, $this>
     */
    public function replies(): HasMany
    {
        return $this->hasMany(Comment::class, 'parent_comment_id');
    }

    /**
     * What came of the comment at each agent that was notified of it, the first notified first.
     *
     * @return HasMany<CommentReceipt, $this>
     */
    public function receipts(): HasMany
    {
        return $this->hasMany(CommentReceipt::class)->oldest('comment_id')->oldest('id');
    }

    /**
     * What came of the comment at this actor; nothing when it was not notified.
     *
     * @param  Actor  $actor
     * @return HasMany<CommentReceipt, $this>
     */
    public function receiptsOf(Actor $actor): HasMany
    {
        return $this->receipts()->forActor($actor);
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the actor may see the comment: it owns the journal, the comment is its own or of a user or agent beside it,
     * or it may see the record. On a record only its viewers may see, nothing but seeing the record counts.
     */
    public function isVisibleTo(Actor $actor): bool
    {
        $record = RecordReference::fromText($this->record);
        $hidden = app(HiddenRecordReader::class);

        if ($hidden->isClosed($actor, $record)) {
            return false;
        }

        return app(JournalOwners::class)->includes($actor)
            || in_array($this->actor_id, app(ActorUserReader::class)->idsBeside($actor), true)
            || ! $hidden->isHidden($actor, $record);
    }

    // ----------[ Getters ]----------

    /**
     * The chat opened at the message the comment is about; none for a comment on any other record.
     *
     * @return Option<string>
     */
    public function messageAddress(): Option
    {
        return $this->message_id->map(fn (string $messageId): string => route('chats.messages.show', [
            'inbox' => RecordReference::fromText($this->record)->id,
            'message' => $messageId,
        ]));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function searchHit(): SearchHit
    {
        return SearchHit::of($this, 'comments.show', "#{$this->number} {$this->text}");
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): CommentResource
    {
        return CommentResource::from($this);
    }

    /**
     * The id of the comment that starts its talk, which is itself for one that answers nothing.
     *
     * @param  array<string, string>  $startIds  the start of each earlier comment, by its id
     * @return string
     */
    public function startIdAmong(array $startIds): string
    {
        return $this->parent_comment_id
            ->map(static fn (string $parentId): string => $startIds[$parentId] ?? $parentId)
            ->getOrElse($this->id);
    }

    /**
     * The comment by its number, with the one it answers.
     */
    #[Override]
    public function toRecordReader(): RecordReaderData
    {
        return CommentReaderData::from($this);
    }

    /**
     * A comment as an item of the comments list, with its number and text.
     */
    #[Override]
    public function toListItem(): ListPageItemData
    {
        return CommentListItemData::from($this);
    }

    /**
     * The comment's actions, the same in its list item's menu and on its reader.
     */
    #[Override]
    public function recordActions(): RecordActionsData
    {
        return CommentActionsData::from($this);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a reply written for another record than the one the comment it answers is on.
     *
     * @param  Option<self>  $repliesTo
     * @param  string  $record
     */
    private static function assertOnRecordOfParent(string $record, Option $repliesTo = new None()): void
    {
        foreach ($repliesTo as $parent) {
            $isOnAnotherRecord = $parent->record !== $record;

            if ($isOnAnotherRecord) {
                throw CommentRefused::replyOnSecondRecord($parent->number);
            }
        }
    }

    /**
     * Refuses to end a talk through one of its replies: only the comment that starts it is dealt with or not.
     */
    private function assertStartsTalk(): void
    {
        foreach ($this->parent_comment_id as $parentId) {
            throw CommentRefused::replyResolved($this->number, $parentId);
        }
    }

    /**
     * Refuses to move a reply away from the comment it answers; its thread moves with the comment that starts it.
     */
    private function assertReplyStaysOnRecord(string $record): void
    {
        if ($this->isReplyMoved($record)) {
            throw CommentRefused::replyMoved($this->number);
        }
    }

    // ----------[ Internals ]----------

    /**
     * The actors still waiting to answer a comment in the same talk.
     *
     * @param  self  $comment
     * @return list<string>
     */
    private static function waitingActorIds(self $comment): array
    {
        return self::waitingActorIdsFor(CommentTalks::talkOf($comment));
    }

    /**
     * The actors still waiting to answer any of the comments.
     *
     * @param  list<self>  $comments
     * @return list<string>
     */
    private static function waitingActorIdsFor(array $comments): array
    {
        $values = array_map(static fn (self $entry): array => ['waitingIds' => [$entry->id]], $comments);

        return app(KnownFrameReader::class)->holdersMatching(AnswerCommentsState::class, $values);
    }

    /**
     * Whether a reply would come to stand on another record than its comment.
     */
    private function isReplyMoved(string $record): bool
    {
        return $record !== $this->record && $this->parent_comment_id->isDefined();
    }

    /**
     * The given value as it is, once a reply is refused a move to another record and the end of its talk.
     */
    private function allowedValueOf(mixed $value, string $property): mixed
    {
        if ($property === 'isResolved') {
            $this->assertStartsTalk();
        }

        if ($property === 'record') {
            $this->assertReplyStaysOnRecord($value);
        }

        return $value;
    }

    /**
     * Gives every reply to the comment, and their replies, the record the comment is on now.
     */
    private function moveRepliesToRecord(): void
    {
        if ($this->wasChanged('record') === false) {
            return;
        }

        foreach ($this->allReplies() as $reply) {
            $reply->record = $this->record;

            $reply->save();

            $moved = new CommentRepliesMoved($reply->id, $reply->number, $reply->record, $reply->parent_comment_id);

            $reply->raise($moved);

            $reply->moveRepliesToRecord();
        }
    }

    /**
     * The record the comment is on.
     */
    private static function recordOf(self $comment): string
    {
        return $comment->record;
    }

    /**
     * The message the comment is about; none for a comment on any other record.
     *
     * @param  self  $comment
     * @return Option<string>
     */
    private static function messageIdOf(self $comment): Option
    {
        return $comment->message_id;
    }

    /**
     * The id of the comment that starts the talk of the comment, so every answer stands directly below it.
     */
    private static function talkStartIdOf(self $comment): string
    {
        return $comment->parent_comment_id->getOrElse($comment->id);
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the comments to those that answer another comment.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function replying(Builder $query): void
    {
        $query->whereNotNull('parent_comment_id');
    }

    /**
     * Limits the comments to those that answer one of the comments.
     *
     * @param  Builder<self>  $query
     * @param  Collection<int, self>  $comments
     */
    #[Scope]
    protected function replyingTo(Builder $query, Collection $comments): void
    {
        $query->whereBelongsTo($comments, 'parentComment');
    }

    /**
     * Limits the comments to those that start a thread, answering no other.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function startingThreads(Builder $query): void
    {
        $query->whereNull('parent_comment_id');
    }

    /**
     * Limits the comments to the talk the comment stands in: the one that starts it, and every answer below that one.
     *
     * @param  Builder<self>  $query
     * @param  self  $comment
     */
    #[Scope]
    protected function inTalkOf(Builder $query, self $comment): void
    {
        $query->inTalksOf([$comment->id]);
    }

    /**
     * Limits the comments to the talks these comments stand in.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $commentIds
     */
    #[Scope]
    protected function inTalksOf(Builder $query, array $commentIds): void
    {
        if ($commentIds === []) {
            $query->whereKey($commentIds);

            return;
        }

        $places = implode(', ', array_fill(0, count($commentIds), '?'));

        $query->whereRaw(<<<SQL
            comments.id in (
                with recursive above (id, parent_id) as (
                    select id, parent_comment_id from comments where id in ({$places})
                    union
                    select comments.id, comments.parent_comment_id
                    from comments join above on comments.id = above.parent_id
                ), talk (id) as (
                    select id from above where parent_id is null
                    union
                    select comments.id from comments join talk on comments.parent_comment_id = talk.id
                )
                select id from talk
            )
            SQL, $commentIds);
    }

    /**
     * Keeps the comments the actor may see: those on a record it may see, and those of its user and the agents of that
     * user. An owner of the journal sees them all, but for those on a record only its viewers may see, which go by that
     * record alone.
     *
     * @param  Builder<self>  $query
     * @param  Actor  $actor
     */
    #[Scope]
    protected function visibleTo(Builder $query, Actor $actor): void
    {
        app(ShownCommentFilter::class)->limit($query, $actor);
    }

    /**
     * Keeps the comments on records of the types.
     *
     * @param  Builder<self>  $query
     * @param  non-empty-list<string>  $types
     */
    #[Scope]
    protected function onTypes(Builder $query, array $types): void
    {
        $query->where(static function (Builder $any) use ($types): void {
            foreach ($types as $type) {
                // Byte by byte ';' follows ':', so the range holds exactly the records of the type in every collation.
                $any->orWhereRaw('(record ~>=~ ? and record ~<~ ?)', ["{$type}:", "{$type};"]);
            }
        });
    }

    /**
     * Keeps the comments on a record.
     *
     * @param  Builder<self>  $query
     * @param  string  $record
     */
    #[Scope]
    protected function onRecord(Builder $query, string $record): void
    {
        $query->where('record', $record);
    }

    /**
     * Keeps the comments on any of the records.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $records
     */
    #[Scope]
    protected function onRecords(Builder $query, array $records): void
    {
        $query->whereIn('record', $records);
    }

    /**
     * Keeps the comments on the records of one type.
     *
     * @param  Builder<self>  $query
     * @param  string  $type
     */
    #[Scope]
    protected function onRecordsOfType(Builder $query, string $type): void
    {
        $query->whereLike('record', addcslashes($type, '\\%_').':%');
    }

    /**
     * Orders the comments by number, oldest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function oldestNumberFirst(Builder $query): void
    {
        $query->orderBy('number');
    }

    /**
     * Keeps the few comments with the highest numbers, the highest first.
     *
     * @param  Builder<self>  $query
     * @param  int  $count
     */
    #[Scope]
    protected function lastNumbers(Builder $query, int $count): void
    {
        $query->orderByDesc('number')->limit($count);
    }

    /**
     * Loads of each comment the one receipt that says how far it has come.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withFurthestReceipt(Builder $query): void
    {
        $query->with(['receipts' => static fn (HasMany $receipts): HasMany => $receipts->furthestOfEachComment()]);
    }
}
