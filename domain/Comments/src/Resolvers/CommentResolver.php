<?php

declare(strict_types=1);

namespace Domain\Comments\Resolvers;

use App\Actors\ActorReference;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Carbon\CarbonImmutable;
use Domain\Comments\Models\Comment;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The Comment records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Comment>
 *
 * @method CommentResolver one(string $id)
 * @method CommentResolver option(string $id)
 * @method CommentResolver collection(string ...$ids)
 * @method CommentResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection submittedAs(ActorReference $actor, string $submissionKey)
 * @method ScopedRecordSelection onTarget(string $type, string $id, int $limit)
 * @method ScopedRecordSelection onTargetAfter(string $type, string $id, string $afterId, int $limit)
 * @method ScopedRecordSelection onTargetWithId(string $type, string $id, string $commentId)
 * @method ScopedRecordSelection publicExcerpts(string $type, string $id, int $characters, int $limit)
 * @method ScopedRecordSelection publicExcerptsAfter(string $type, string $id, CarbonImmutable $writtenAt, string $afterId, int $characters, int $limit)
 * @method ScopedRecordSelection amongWithTargets(list $ids)
 * @method ScopedRecordSelection amongWithAnchors(list $ids)
 */
class CommentResolver extends ModelResolver
{
    /**
     * @return class-string<Comment>
     */
    public static function modelClass(): string
    {
        return Comment::class;
    }

    /**
     * The actor's comment sent under this submission key.
     *
     * @return ScopedRecordSelection<Comment>
     */
    protected static function scopeSubmittedAs(ActorReference $actor, string $submissionKey): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->submittedAs($actor, $submissionKey));
    }

    /**
     * The first comments on the record, oldest first, with their anchors.
     *
     * @return ScopedRecordSelection<Comment>
     */
    protected static function scopeOnTarget(string $type, string $id, int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->onTarget($type, $id)
            ->withAnchor()
            ->limit($limit));
    }

    /**
     * The comments on the record after this one, oldest first, with their anchors.
     *
     * @return ScopedRecordSelection<Comment>
     */
    protected static function scopeOnTargetAfter(string $type, string $id, string $afterId, int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->onTarget($type, $id)
            ->withAnchor()
            ->where('id', '>', $afterId)
            ->limit($limit));
    }

    /**
     * The comment with this id on the record, with its anchor.
     *
     * @return ScopedRecordSelection<Comment>
     */
    protected static function scopeOnTargetWithId(string $type, string $id, string $commentId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->onTarget($type, $id)
            ->withAnchor()
            ->whereKey($commentId));
    }

    /**
     * The first public comments on the record as excerpts, in order.
     *
     * @return ScopedRecordSelection<Comment>
     */
    protected static function scopePublicExcerpts(string $type, string $id, int $characters, int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->publiclyOrderedOn($type, $id)
            ->excerpts($characters)
            ->limit($limit));
    }

    /**
     * The public comments on the record written after this point, as excerpts, in order.
     *
     * @return ScopedRecordSelection<Comment>
     */
    protected static function scopePublicExcerptsAfter(
        string $type,
        string $id,
        CarbonImmutable $writtenAt,
        string $afterId,
        int $characters,
        int $limit,
    ): ScopedRecordSelection {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->publiclyOrderedOn($type, $id)
            ->writtenAfter($writtenAt, $afterId)
            ->excerpts($characters)
            ->limit($limit));
    }

    /**
     * These comments with only the record each is on.
     *
     * @param  list<string>  $ids
     * @return ScopedRecordSelection<Comment>
     */
    protected static function scopeAmongWithTargets(array $ids): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->whereKey($ids)
            ->select(['id', 'target_type', 'target_id']));
    }

    /**
     * These comments with their anchors.
     *
     * @param  list<string>  $ids
     * @return ScopedRecordSelection<Comment>
     */
    protected static function scopeAmongWithAnchors(array $ids): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($ids)->withAnchor());
    }
}
