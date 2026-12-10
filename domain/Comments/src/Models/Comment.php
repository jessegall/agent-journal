<?php

declare(strict_types=1);

namespace Domain\Comments\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Records\RecordReference;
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
final class Comment extends RootModel
{
    private const int TEXT_MAX_LENGTH = 4000;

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
        $comment->number = self::nextNumber();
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

    // ----------[ Asserts ]----------

    /**
     * Refuses a text that is empty or too long.
     */
    private static function assertValidText(string $value): void
    {
        if ($value === '' || mb_strlen($value) > self::TEXT_MAX_LENGTH) {
            throw CommentRefused::invalidText($value);
        }
    }

    // ----------[ Internals ]----------

    /**
     * The next value of the comment sequence: journal-wide, never given twice, gaps allowed after a rollback.
     */
    private static function nextNumber(): int
    {
        $next = new self()->getConnection()->selectOne("select nextval('comments_number_seq') as number");

        return (int) $next->number;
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
     * Keeps the comments whose text holds the words.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function matching(Builder $query, string $words): void
    {
        $query->whereLike('text', '%'.$words.'%');
    }
}
