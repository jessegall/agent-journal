<?php

declare(strict_types=1);

namespace Domain\Comments\Resolvers;

use App\Support\Resolver\ModelResolver;
use Domain\Comments\Models\Comment;
use Domain\Comments\Resolvers\Concerns\CommentResolverIdeSupport;
use Domain\Comments\Resolvers\Scopes\CommentResolverScopes;

/**
 * The Comment records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Comment>
 */
class CommentResolver extends ModelResolver
{
    use CommentResolverIdeSupport;
    use CommentResolverScopes;
}
