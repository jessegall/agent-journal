<?php

declare(strict_types=1);

namespace Domain\Comments\Models;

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
use Domain\Comments\Resources\CommentResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Spatie\LaravelData\Optional;

/**
 * A remark written on a record of any domain, such as a task or a document. The root of the Comments domain.
 *
 * @property string $id
 * @property string $actor_id
 * @property int $number
 * @property string $text
 * @property string $record
 */
#[Table('comments')]
final class Comment extends RootModel implements ListedRecord, ReadableRecord
{
    use MatchesWords;

    protected const string WORDS_COLUMN = 'text';

    private const int TEXT_MAX_LENGTH = 4000;

    private const string READER_RECORD = 'Record';

    private const string READER_AUTHOR = 'Author';

    // ----------[ Constructors ]----------

    /**
     * A new comment with the next comment number.
     */
    public static function create(Actor $actor, CreateCommentData $data): self
    {
        $label = trim($data->text);
        self::assertValidText($label);

        $comment = new self();
        $comment->actor_id = $actor->getKey();
        $comment->number = NumberAllocator::of(self::class)->next();
        $comment->text = $label;
        $comment->record = RecordReference::fromText($data->record)->toText();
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
        return RecordReaderData::titled("Comment {$this->number}")
            ->withField(self::READER_RECORD, $this->record)
            ->withField(self::READER_AUTHOR, $this->actor_id)
            ->withBody($this->text);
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
     */
    public function toReaderLine(): ReaderLineData
    {
        return new ReaderLineData($this->text, "Comment {$this->number}");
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
