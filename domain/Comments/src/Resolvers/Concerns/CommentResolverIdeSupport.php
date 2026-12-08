<?php

declare(strict_types=1);

namespace Domain\Comments\Resolvers\Concerns;

use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use Domain\Comments\Models\Comment;
use Domain\Comments\Resolvers\CommentResolver;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The reads by id of CommentResolver, typed for the editor and PHPStan: each names what resolve() gives after it.
 */
trait CommentResolverIdeSupport
{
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
