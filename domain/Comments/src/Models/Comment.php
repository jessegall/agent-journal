<?php

declare(strict_types=1);

namespace Domain\Comments\Models;

use App\Casts\OptionCast;
use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Concerns\MatchesNumber;
use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Domains\Contracts\NumberedRecord;
use App\Engine\Domains\NumberAllocator;
use App\Engine\Domains\RootModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Data\ListPageItemData;
use App\Http\Data\ReaderLineData;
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
use Domain\Comments\Events\CommentUpdated;
use Domain\Comments\Exceptions\CommentRefused;
use Domain\Comments\Models\Concerns\Api\CommentRelationApi;
use Domain\Comments\Resources\CommentResource;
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
 * @property Option<string> $replies_to_comment_id
 * @property-read Collection<int, Comment> $replies
 * @property-read int|null $replies_count
 * @property-read Comment|null $repliesToComment
 *
 * @method static \App\Engine\Domains\ModelQuery<static> containingWords(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> lastNumbers(int $count)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> ofActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> ofActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> oldestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> onRecord(string $record)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> replying()
 * @method static \App\Engine\Domains\ModelQuery<static> startingThreads()
 * @method static \App\Engine\Domains\ModelQuery<static> withNumber(int $number)
 *
 * @mixin \Eloquent
 */
#[Table('comments')]
final class Comment extends RootModel implements ActionableRecord, ListedRecord, NumberedRecord, ReadableRecord
{
    use BelongsToOneActor;
    use CommentRelationApi;
    use MatchesNumber;
    use MatchesWords;

    /**
     * The words column.
     */
    protected const string WORDS_COLUMN = 'text';

    /**
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'replies_to_comment_id' => OptionCast::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new comment with the next comment number.
     *
     * @param  Actor  $actor
     * @param  Option<self>  $repliesTo
     * @param  CreateCommentData  $data
     * @return self
     */
    public static function create(Actor $actor, Option $repliesTo, CreateCommentData $data): self
    {
        $comment = new self();

        self::assertOnRecordOfParent($data->record, $repliesTo);

        $comment->fillFromData($data);

        $comment->setActor($actor);

        $comment->number = NumberAllocator::of(self::class)->next();
        $comment->replies_to_comment_id = $repliesTo->map(self::idOf(...));
        $comment->record = $repliesTo->map(self::recordOf(...))->getOrElse($data->record);

        $comment->save();

        $comment->raise(new CommentCreated($comment->id, $comment->number));

        return $comment;
    }

    // ----------[ Relations ]----------

    /**
     * The replies to comment of the comment.
     *
     * @return BelongsTo<Comment, $this>
     */
    public function repliesToComment(): BelongsTo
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
        return $this->hasMany(Comment::class, 'replies_to_comment_id');
    }

    // ----------[ Mutations ]----------

    /**
     * Changes the comment's text and record that were given.
     */
    public function updateWith(UpdateCommentData $data): void
    {
        $this->fillFromData($data, $this->keptOnItsRecord(...));

        $this->save();
        $this->moveRepliesToRecord();
        $this->raise(new CommentUpdated($this->id, $this->number));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function delete(): bool
    {
        $deleted = (bool) parent::delete();

        $this->raise(new CommentDeleted($this->id, $this->number));

        return $deleted;
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): CommentResource
    {
        return CommentResource::from($this);
    }

    /**
     * The comment with the record it is on, its author and its text.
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
     * The comment as a line of the reader of the record it is on.
     *
     * @param  array<string, int>  $numbers  the numbers of the comments on the same record, by id
     * @return ReaderLineData
     */
    public function toReaderLine(array $numbers): ReaderLineData
    {
        $replyKey = $this->replies_to_comment_id->getOrElse('');
        $replied = Option::fromArraysValue($numbers, $replyKey);
        $replies = $replied->map(self::repliesNote(...))->getOrElse('');

        return ReaderLineData::from([
            'text' => $this->text,
            'note' => __('comments.to_reader_line.note', ['number' => $this->number, 'replies' => $replies]),
        ]);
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
     * Whether it is reply moved.
     */
    private function isReplyMoved(string $record): bool
    {
        return $record !== $this->record && $this->replies_to_comment_id->isDefined();
    }

    /**
     * The given value as it is, once a reply is refused a move to another record.
     */
    private function keptOnItsRecord(mixed $value, string $property): mixed
    {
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
            $reply->raise(new CommentUpdated($reply->id, $reply->number));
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
     * The part of a reader line that names the comment answered.
     */
    private static function repliesNote(int $number): string
    {
        return __('comments.replies_note', ['number' => $number]);
    }

    /**
     * The id of the comment.
     */
    private static function idOf(self $comment): string
    {
        return $comment->id;
    }

    // ----------[ Queries ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function invalidatedBy(): array
    {
        return [
            CommentEvent::class,
        ];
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
        $query->whereNotNull('replies_to_comment_id');
    }

    /**
     * Limits the comments to those that start a thread, answering no other.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function startingThreads(Builder $query): void
    {
        $query->whereNull('replies_to_comment_id');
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
}
