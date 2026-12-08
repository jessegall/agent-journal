<?php

declare(strict_types=1);

namespace Domain\Comments\Resolvers;

use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use Domain\Comments\Models\Comment;
use Domain\Comments\Resolvers\Scopes\CommentResolverScopes;
use Illuminate\Support\Collection;
use PhpOption\Option;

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
    use CommentResolverScopes;

    /**
     * @return class-string<Comment>
     */
    public static function modelClass(): string
    {
        return Comment::class;
    }

    /**
     * The Comment of the id; a missing one is refused by name.
     *
     * @return CommentResolver<Comment>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The Comment of the id, or none.
     *
     * @return CommentResolver<Option<Comment>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every Comment of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return CommentResolver<Collection<int, Comment>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }
}
