<?php

declare(strict_types=1);

namespace Domain\Comments\Resolvers;

use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Support\Resolver\ModelResolver;
use Domain\Comments\Models\Comment;
use Domain\Comments\Resolvers\Generated\CommentResolverMakers;

/**
 * The Comment records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in CommentResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<Comment>
 */
class CommentResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use CommentResolverMakers<T>
     */
    use CommentResolverMakers;
}
