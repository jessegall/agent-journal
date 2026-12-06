<?php

declare(strict_types=1);

namespace Domain\Comments\Resolvers;

use App\Actors\ActorReference;
use App\Resolvers\Contracts\SubjectResolver;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Carbon\CarbonImmutable;
use Domain\Comments\Models\Comment;
use Domain\Comments\Resolvers\Generated\CommentResolverMakers;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The Comment records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in CommentResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<Comment>
 *
 * @method static CommentResolver<Comment> & RecordResolver<Comment> oneById(string $id)
 * @method static CommentResolver<Option<Comment>> & OptionResolver<Comment> optionalById(string $id)
 * @method static CommentResolver<Collection<int, Comment>> & CollectionResolver<Comment> manyById(string ...$ids)
 * @method static CommentResolver<LengthAwarePaginator<int, Comment>> & PaginatorResolver<Comment> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecordSelection<Comment, CommentResolver<Comment> & RecordResolver<Comment>, CommentResolver<Option<Comment>> & OptionResolver<Comment>, CommentResolver<Collection<int, Comment>> & CollectionResolver<Comment>, CommentResolver<LengthAwarePaginator<int, Comment>> & PaginatorResolver<Comment>> submittedAs(ActorReference $actor, string $submissionKey)
 * @method static ScopedRecordSelection<Comment, CommentResolver<Comment> & RecordResolver<Comment>, CommentResolver<Option<Comment>> & OptionResolver<Comment>, CommentResolver<Collection<int, Comment>> & CollectionResolver<Comment>, CommentResolver<LengthAwarePaginator<int, Comment>> & PaginatorResolver<Comment>> onTarget(string $type, string $id, int $limit)
 * @method static ScopedRecordSelection<Comment, CommentResolver<Comment> & RecordResolver<Comment>, CommentResolver<Option<Comment>> & OptionResolver<Comment>, CommentResolver<Collection<int, Comment>> & CollectionResolver<Comment>, CommentResolver<LengthAwarePaginator<int, Comment>> & PaginatorResolver<Comment>> onTargetAfter(string $type, string $id, string $afterId, int $limit)
 * @method static ScopedRecordSelection<Comment, CommentResolver<Comment> & RecordResolver<Comment>, CommentResolver<Option<Comment>> & OptionResolver<Comment>, CommentResolver<Collection<int, Comment>> & CollectionResolver<Comment>, CommentResolver<LengthAwarePaginator<int, Comment>> & PaginatorResolver<Comment>> onTargetWithId(string $type, string $id, string $commentId)
 * @method static ScopedRecordSelection<Comment, CommentResolver<Comment> & RecordResolver<Comment>, CommentResolver<Option<Comment>> & OptionResolver<Comment>, CommentResolver<Collection<int, Comment>> & CollectionResolver<Comment>, CommentResolver<LengthAwarePaginator<int, Comment>> & PaginatorResolver<Comment>> publicExcerpts(string $type, string $id, int $characters, int $limit)
 * @method static ScopedRecordSelection<Comment, CommentResolver<Comment> & RecordResolver<Comment>, CommentResolver<Option<Comment>> & OptionResolver<Comment>, CommentResolver<Collection<int, Comment>> & CollectionResolver<Comment>, CommentResolver<LengthAwarePaginator<int, Comment>> & PaginatorResolver<Comment>> publicExcerptsAfter(string $type, string $id, CarbonImmutable $writtenAt, string $afterId, int $characters, int $limit)
 * @method static ScopedRecordSelection<Comment, CommentResolver<Comment> & RecordResolver<Comment>, CommentResolver<Option<Comment>> & OptionResolver<Comment>, CommentResolver<Collection<int, Comment>> & CollectionResolver<Comment>, CommentResolver<LengthAwarePaginator<int, Comment>> & PaginatorResolver<Comment>> amongWithTargets(list<string> $ids)
 * @method static ScopedRecordSelection<Comment, CommentResolver<Comment> & RecordResolver<Comment>, CommentResolver<Option<Comment>> & OptionResolver<Comment>, CommentResolver<Collection<int, Comment>> & CollectionResolver<Comment>, CommentResolver<LengthAwarePaginator<int, Comment>> & PaginatorResolver<Comment>> amongWithAnchors(list<string> $ids)
 */
class CommentResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use CommentResolverMakers<T>
     */
    use CommentResolverMakers;

    /**
     * The actor's comment sent under this submission key.
     *
     * @return ScopedRecordSelection<Comment, CommentResolver<Comment> & RecordResolver<Comment>, CommentResolver<Option<Comment>> & OptionResolver<Comment>, CommentResolver<Collection<int, Comment>> & CollectionResolver<Comment>, CommentResolver<LengthAwarePaginator<int, Comment>> & PaginatorResolver<Comment>>
     */
    protected static function scopeSubmittedAs(ActorReference $actor, string $submissionKey): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->submittedAs($actor, $submissionKey));
    }

    /**
     * The first comments on the record, oldest first, with their anchors.
     *
     * @return ScopedRecordSelection<Comment, CommentResolver<Comment> & RecordResolver<Comment>, CommentResolver<Option<Comment>> & OptionResolver<Comment>, CommentResolver<Collection<int, Comment>> & CollectionResolver<Comment>, CommentResolver<LengthAwarePaginator<int, Comment>> & PaginatorResolver<Comment>>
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
     * @return ScopedRecordSelection<Comment, CommentResolver<Comment> & RecordResolver<Comment>, CommentResolver<Option<Comment>> & OptionResolver<Comment>, CommentResolver<Collection<int, Comment>> & CollectionResolver<Comment>, CommentResolver<LengthAwarePaginator<int, Comment>> & PaginatorResolver<Comment>>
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
     * @return ScopedRecordSelection<Comment, CommentResolver<Comment> & RecordResolver<Comment>, CommentResolver<Option<Comment>> & OptionResolver<Comment>, CommentResolver<Collection<int, Comment>> & CollectionResolver<Comment>, CommentResolver<LengthAwarePaginator<int, Comment>> & PaginatorResolver<Comment>>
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
     * @return ScopedRecordSelection<Comment, CommentResolver<Comment> & RecordResolver<Comment>, CommentResolver<Option<Comment>> & OptionResolver<Comment>, CommentResolver<Collection<int, Comment>> & CollectionResolver<Comment>, CommentResolver<LengthAwarePaginator<int, Comment>> & PaginatorResolver<Comment>>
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
     * @return ScopedRecordSelection<Comment, CommentResolver<Comment> & RecordResolver<Comment>, CommentResolver<Option<Comment>> & OptionResolver<Comment>, CommentResolver<Collection<int, Comment>> & CollectionResolver<Comment>, CommentResolver<LengthAwarePaginator<int, Comment>> & PaginatorResolver<Comment>>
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
     * @return ScopedRecordSelection<Comment, CommentResolver<Comment> & RecordResolver<Comment>, CommentResolver<Option<Comment>> & OptionResolver<Comment>, CommentResolver<Collection<int, Comment>> & CollectionResolver<Comment>, CommentResolver<LengthAwarePaginator<int, Comment>> & PaginatorResolver<Comment>>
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
     * @return ScopedRecordSelection<Comment, CommentResolver<Comment> & RecordResolver<Comment>, CommentResolver<Option<Comment>> & OptionResolver<Comment>, CommentResolver<Collection<int, Comment>> & CollectionResolver<Comment>, CommentResolver<LengthAwarePaginator<int, Comment>> & PaginatorResolver<Comment>>
     */
    protected static function scopeAmongWithAnchors(array $ids): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($ids)->withAnchor());
    }
}
