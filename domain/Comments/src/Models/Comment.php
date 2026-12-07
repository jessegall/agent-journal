<?php

declare(strict_types=1);

namespace Domain\Comments\Models;

use App\Actors\ActorReference;
use App\Mcp\Concerns\Linkable;
use App\Records\Contracts\Commentable;
use App\Records\Contracts\Shareable;
use App\Records\Dtos\ShareRelationSet;
use App\Support\Data\RecordIdentity;
use App\Support\Eloquent\Accessor;
use App\Support\Eloquent\Contracts\RootModel;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Domain\Comments\Data\TextAnchor;
use Domain\Comments\Dtos\CommentSubmission;
use Domain\Comments\Events\CommentPosted;
use Domain\Comments\Exceptions\CommentImmutable;
use Domain\Comments\Models\Concerns\Relations\CommentAnchorRelation;
use Domain\Comments\Resources\CommentResource;
use Domain\Comments\Support\Exceptions\SubmissionKeyConflict;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Override;

/**
 * @property string $id
 * @property string $target_type
 * @property string $target_id
 * @property string $author_type
 * @property string $author_id
 * @property string $body
 * @property string $submission_key
 * @property string $submission_hash
 * @property CarbonImmutable $created_at
 * @property-read CommentAnchor|null $anchor
 * @property-read ActorReference $author
 * @property-read mixed $location_label
 * @property-read mixed $target
 *
 * @mixin \Eloquent
 */
final class Comment extends JournalModel implements RootModel, Shareable
{
    use CommentAnchorRelation;
    use Linkable;

    public const null UPDATED_AT = null;

    protected static function booted(): void
    {
        self::updating(fn (self $comment) => $comment->assertUnedited());
    }

    // ----------[ Constructors ]----------

    /**
     * A comment on a record; an anchor written for it makes it about an exact place in one version of its text.
     */
    public static function create(
        Model&Commentable $target,
        ActorReference $author,
        CommentSubmission $submission,
        string $key,
    ): self {
        $comment = new self();
        $comment->setSubmission($target, $author, $submission, $key);

        $comment->saveAndAssert();
        $comment->raise(new CommentPosted($comment->id, $comment->target));

        return $comment;
    }

    // ----------[ Getters ]----------

    /**
     * The comment's id for a retry of the submission it was written from; a different submission under its key is
     * refused.
     *
     * @throws SubmissionKeyConflict
     */
    public function idFor(CommentSubmission $submission): string
    {
        if ($this->submission_hash !== $submission->digest()) {
            throw SubmissionKeyConflict::for($this->submission_key);
        }

        return $this->id;
    }

    /**
     * The comment as it is sent out.
     */
    public function asResource(): CommentResource
    {
        return CommentResource::from($this);
    }

    public function textAnchor(): TextAnchor|null
    {
        return $this->anchor?->asResource()->anchorText;
    }

    public function shareIdentity(): RecordIdentity
    {
        return new RecordIdentity(self::linkType(), $this->id);
    }

    // ----------[ Accessors ]----------

    /**
     * Who left the comment, as an actor.
     *
     * @return Attribute<ActorReference, never>
     */
    protected function author(): Attribute
    {
        return Accessor::get(fn () => ActorReference::fromStored($this->author_type, $this->author_id));
    }

    /**
     * The record the comment is on.
     *
     * @return Attribute<RecordIdentity, never>
     */
    protected function target(): Attribute
    {
        return Accessor::get(fn () => new RecordIdentity($this->target_type, $this->target_id));
    }

    /**
     * What the comment is about, in a few words: the whole record, or the version and lines of its text.
     *
     * @return Attribute<non-falsy-string, never>
     */
    protected function locationLabel(): Attribute
    {
        return Accessor::get(function () {
            if ($this->anchor === null) {
                return 'on the whole record';
            }

            return "on {$this->anchor->version_label}, lines {$this->anchor->first_line}-{$this->anchor->last_line}";
        });
    }

    // ----------[ Relations ]----------

    /**
     * The place in the record's text the comment is about; a comment about the whole record has none.
     *
     * @return HasOne<CommentAnchor, $this>
     */
    public function anchor(): HasOne
    {
        return $this->hasOne(CommentAnchor::class);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses every edit: a comment stays as it was written.
     *
     * @throws CommentImmutable
     */
    private function assertUnedited(): never
    {
        throw CommentImmutable::for($this->id);
    }

    // ----------[ Internals ]----------

    private function setSubmission(
        Model&Commentable $target,
        ActorReference $author,
        CommentSubmission $submission,
        string $key,
    ): void {
        $this->body = $submission->body;
        $this->submission_key = $key;
        $this->submission_hash = $submission->digest();
        $this->target_type = $target->getMorphClass();
        $this->target_id = (string) $target->getKey();
        $this->author_type = $author->type;
        $this->author_id = $author->id;
    }

    // ----------[ Queries ]----------

    /**
     * A comment reaches no other record; it is shared only through its parent.
     */
    #[Override]
    public static function shareRelations(): ShareRelationSet
    {
        return ShareRelationSet::none();
    }

    // ----------[ Scopes ]----------

    /**
     * The comments on one record, oldest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function onTarget(Builder $query, string $type, string $id): void
    {
        $query->where('target_type', $type)->where('target_id', $id)->orderBy('id');
    }

    /**
     * The comments on one record, oldest first by written time and then id.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function publiclyOrderedOn(Builder $query, string $type, string $id): void
    {
        $query->where('target_type', $type)->where('target_id', $id)->orderBy('created_at')->orderBy('id');
    }

    /**
     * The comments written after this position, by written time and then id.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function writtenAfter(Builder $query, CarbonImmutable $writtenAt, string $id): void
    {
        $query->where(fn (Builder $later) => $later->laterThan($writtenAt, $id));
    }

    /**
     * The columns a public page shows: the id and written time, the quote of its anchor, and the body cut to its first
     * characters by the database, so a long body is never loaded.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function excerpts(Builder $query, int $characters): void
    {
        $query->select(['id', 'created_at'])
            ->selectRaw('left(body, ?) as excerpt', [$characters])
            ->with('anchor:comment_id,quote');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function submittedAs(Builder $query, ActorReference $author, string $key): void
    {
        $query->where('author_type', $author->type)->where('author_id', $author->id)->where('submission_key', $key);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withAnchor(Builder $query): void
    {
        $query->with('anchor');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function laterThan(Builder $query, CarbonImmutable $writtenAt, string $id): void
    {
        $query
            ->where('created_at', '>', $writtenAt)
            ->orWhere(fn (Builder $same) => $same->where('created_at', $writtenAt)->where('id', '>', $id));
    }
}
