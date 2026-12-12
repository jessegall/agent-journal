<?php

declare(strict_types=1);

namespace Domain\Comments\Models;

use App\Casts\OptionCast;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Domains\NumberAllocator;
use App\Engine\Domains\RequiredText;
use App\Engine\Domains\RootModel;
use App\Engine\Records\RecordReference;
use App\Http\Data\ListPageItemData;
use App\Http\Data\ReaderLineData;
use App\Http\Data\RecordReaderData;
use App\Http\Enums\Icon;
use App\Http\Pages\Contracts\ListedRecord;
use App\Http\Pages\Contracts\ReadableRecord;
use Domain\Comments\Data\CreateCommentData;
use Domain\Comments\Data\UpdateCommentData;
use Domain\Comments\Events\CommentCreated;
use Domain\Comments\Events\CommentDeleted;
use Domain\Comments\Events\CommentUpdated;
use Domain\Comments\Exceptions\CommentRefused;
use Domain\Comments\Http\CommentReplyForm;
use Domain\Comments\Resources\CommentResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use PhpOption\Option;
use Spatie\LaravelData\Optional;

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
 *
 * @method static \App\Engine\Domains\ModelQuery<static> containingWords(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> oldestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> onRecord(string $record)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('comments')]
final class Comment extends RootModel implements ListedRecord, ReadableRecord
{
    use MatchesWords;

    protected const string WORDS_COLUMN = 'text';

    private const int TEXT_MAX_LENGTH = 4000;

    private const string READER_RECORD = 'Record';

    private const string READER_REPLIES_TO = 'Answers';

    /**
     * @return array<string, string>
     */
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
     * @param  Option<string>  $repliesToCommentId
     * @return self
     */
    public static function create(Actor $actor, CreateCommentData $data, Option $repliesToCommentId): self
    {
        $label = trim($data->text);
        self::assertValidText($label);

        $comment = new self();
        $comment->actor_id = $actor->getKey();
        $comment->number = NumberAllocator::of(self::class)->next();
        $comment->text = $label;
        $comment->record = RecordReference::fromText($data->record)->toText();
        $comment->replies_to_comment_id = $repliesToCommentId;
        $comment->save();
        $comment->raise(new CommentCreated($comment->id, $comment->number));

        return $comment;
    }

    // ----------[ Mutations ]----------

    /**
     * Changes the comment's text and record that were given.
     */
    public function updateWith(UpdateCommentData $data): void
    {
        if (! $data->text instanceof Optional) {
            $this->text = trim($data->text);
            self::assertValidText($this->text);
        }

        if (! $data->record instanceof Optional) {
            $this->record = $data->record;
        }

        $this->save();
        $this->raise(new CommentUpdated($this->id, $this->number));
    }

    public function delete(): bool
    {
        $deleted = (bool) parent::delete();
        $this->raise(new CommentDeleted($this->id, $this->number));

        return $deleted;
    }

    // ----------[ Getters ]----------

    public function asResource(): CommentResource
    {
        return CommentResource::from($this);
    }

    /**
     * The comment with the record it is on, its author and its text.
     */
    public function toRecordReader(): RecordReaderData
    {
        $replied = $this->repliedNumber()->map(self::commentLabel(...));
        $reply = CommentReplyForm::of($this->asResource());

        return RecordReaderData::titled($this->text)
            ->withMeta("Comment {$this->number}")
            ->withField(self::READER_RECORD, $this->record)
            ->withFieldWhenSet(self::READER_REPLIES_TO, $replied)
            ->withPrimaryFormAction(CommentReplyForm::LABEL, $reply);
    }

    /**
     * A comment as an item of the comments list, with its number and text.
     */
    public function toListItem(): ListPageItemData
    {
        return ListPageItemData::of($this->id, "#{$this->number} {$this->text}", Icon::Speech, route('comments.show', $this->id));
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

        return ReaderLineData::from(['text' => $this->text, 'note' => "Comment {$this->number}{$replies}"]);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a text that is empty or too long.
     */
    private static function assertValidText(string $value): void
    {
        RequiredText::assertFits($value, self::TEXT_MAX_LENGTH, CommentRefused::invalidText(...));
    }

    // ----------[ Internals ]----------

    /**
     * The number of the comment this one answers; none for a comment that answers none.
     *
     * @return Option<int>
     */
    private function repliedNumber(): Option
    {
        return $this->replies_to_comment_id->flatMap(self::numberOf(...));
    }

    /**
     * The number of a comment, when it still exists.
     *
     * @return Option<int>
     */
    private static function numberOf(string $commentId): Option
    {
        $number = self::query()->whereKey($commentId)->value('number');

        return Option::fromValue($number);
    }

    /**
     * A comment's name by its number.
     */
    private static function commentLabel(int $number): string
    {
        return "Comment {$number}";
    }

    /**
     * The part of a reader line that names the comment answered.
     */
    private static function repliesNote(int $number): string
    {
        return " · answers comment {$number}";
    }

    // ----------[ Scopes ]----------

    /**
     * Orders the comments by number, newest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestNumberFirst(Builder $query): void
    {
        $query->orderByDesc('number');
    }

    /**
     * Keeps the comments on a record.
     *
     * @param  Builder<self>  $query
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
}
