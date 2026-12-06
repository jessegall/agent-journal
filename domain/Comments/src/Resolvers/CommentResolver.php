<?php

declare(strict_types=1);

namespace Domain\Comments\Resolvers;

use App\Actors\ActorReference;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\ScopedRecords;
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
 * @implements ResolvesRecordsContract<Comment>
 *
 * @method static ScopedRecords<Comment, CommentResolver<Comment> & RecordResolver<Comment>, CommentResolver<Option<Comment>> & OptionResolver<Comment>, CommentResolver<Collection<int, Comment>> & CollectionResolver<Comment>, CommentResolver<LengthAwarePaginator<int, Comment>> & PaginatorResolver<Comment>> submittedAs(ActorReference $actor, string $submissionKey)
 */
class CommentResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use CommentResolverMakers<T>
     */
    use CommentResolverMakers;

    /**
     * The actor's comment sent under this submission key.
     *
     * @return ScopedRecords<Comment, CommentResolver<Comment> & RecordResolver<Comment>, CommentResolver<Option<Comment>> & OptionResolver<Comment>, CommentResolver<Collection<int, Comment>> & CollectionResolver<Comment>, CommentResolver<LengthAwarePaginator<int, Comment>> & PaginatorResolver<Comment>>
     */
    protected static function scopeSubmittedAs(ActorReference $actor, string $submissionKey): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->submittedAs($actor, $submissionKey));
    }
}
