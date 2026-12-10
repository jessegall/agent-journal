<?php

declare(strict_types=1);

namespace Domain\Comments\Models;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\Accessor;
use App\Deprecated\Models\Support\Attributes\ResolverNarrowing;
use App\Deprecated\Models\Support\Contracts\RootModel;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Records\Contracts\Commentable;
use App\Deprecated\Records\Contracts\Shareable;
use App\Deprecated\Records\Dtos\ShareRelationSet;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\Support\Data\RecordIdentity;
use App\Deprecated\Support\IdListPage;
use Carbon\CarbonImmutable;
use Domain\Comments\Data\TextAnchor;
use Domain\Comments\Dtos\Support\CommentCursor;
use Domain\Comments\Dtos\Support\CommentSubmission;
use Domain\Comments\Events\CommentPosted;
use Domain\Comments\Exceptions\CommentImmutable;
use Domain\Comments\Models\Concerns\Api\CommentRelationApi;
use Domain\Comments\Resources\CommentResource;
use Domain\Comments\Support\Exceptions\SubmissionKeyConflict;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Override;
use PhpOption\Option;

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
 * @property-read non-falsy-string $location_label
 * @property-read RecordMetadata $record_metadata
 * @property-read RecordIdentity $target
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class Comment extends JournalModel implements RootModel, Shareable
{
    use CommentRelationApi;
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

    // ----------[ Predicates ]----------

    /**
     * Whether the comment was written on the record.
     */
    public function isOn(RecordIdentity $record): bool
    {
        return $this->target_type === $record->type && $this->target_id === $record->id;
    }

    // ----------[ Getters ]----------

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
     * Refuses a submission under this comment's key that differs from the one that made it.
     *
     * @throws SubmissionKeyConflict
     */
    public function assertSameSubmission(CommentSubmission $submission): void
    {
        if (! $this->matchesSubmission($submission)) {
            throw SubmissionKeyConflict::for($this->submission_key);
        }
    }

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
     * The comments on the record after the page's cursor, in id order.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function onTargetIdPage(Builder $query, RecordIdentity $target, IdListPage $page): void
    {
        $query->onTarget($target->type, $target->id)->onIdPage($page);
    }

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
     * The first comments on the record after the cursor, oldest first by written time and then id, each with its
     * anchor's quote and its body cut by the database to its first characters, so a long body is never loaded.
     *
     * @param  Builder<self>  $query
     * @param  Option<CommentCursor>  $cursor
     */
    #[Scope, ResolverNarrowing]
    protected function publicExcerpts(Builder $query, RecordIdentity $parent, Option $cursor, int $characters, int $count): void
    {
        $query->where('target_type', $parent->type)->where('target_id', $parent->id)->orderBy('created_at')->orderBy('id');

        if ($cursor->isDefined()) {
            $after = $cursor->get();
            $query->where(fn (Builder $later) => $later->laterThan($after->writtenAt, $after->id));
        }

        $query->select(['id', 'created_at'])
            ->selectSubstring('body', 1, $characters, 'excerpt')
            ->with('anchor:comment_id,quote')
            ->limit($count);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function submittedAs(Builder $query, ActorReference $author, string $key): void
    {
        $query->where('author_type', $author->type)->where('author_id', $author->id)->where('submission_key', $key);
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

    private function matchesSubmission(CommentSubmission $submission): bool
    {
        return $this->submission_hash === $submission->digest();
    }
}
