<?php

declare(strict_types=1);

namespace Domain\Comments\Resolvers;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Support\Data\RecordIdentity;
use App\Deprecated\Support\IdListPage;
use App\Deprecated\Support\Resolver\Delegates\CollectionResolver;
use App\Deprecated\Support\Resolver\Delegates\OneResolver;
use App\Deprecated\Support\Resolver\Delegates\OptionResolver;
use App\Deprecated\Support\Resolver\Delegates\PaginatorResolver;
use App\Deprecated\Support\Resolver\Enums\ReadLock;
use App\Deprecated\Support\Resolver\ModelResolver;
use Carbon\CarbonImmutable;
use Domain\Comments\Dtos\Support\CommentCursor;
use Domain\Comments\Models\Comment;
use Illuminate\Pagination\LengthAwarePaginator;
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
 * Written by php tools/refactor resolver-methods:
 *
 * @method CommentResolver<T> byId(string $id)
 * @method CommentResolver<T> byIds(list<string> $ids)
 * @method CommentResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method CommentResolver<T> ignoringMissing()
 * @method CommentResolver<T> onTargetIdPage(RecordIdentity $target, IdListPage $page)
 * @method CommentResolver<T> publicExcerpts(RecordIdentity $parent, Option<CommentCursor> $cursor, int $characters, int $count)
 * @method CommentResolver<T> submittedAs(ActorReference $author, string $key)
 * @method CommentResolver<T> createdBefore(CarbonImmutable $moment)
 * @method CommentResolver<T> createdAfter(CarbonImmutable $moment)
 * @method CommentResolver<T> oldestFirst()
 * @method CommentResolver<T> newestFirst()
 * @method CommentResolver<T> updatedSince(CarbonImmutable $moment)
 *
 * @deprecated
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
     * The record of the id; a missing one is refused by name.
     *
     * @return CommentResolver<Comment>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The record of the id, or none.
     *
     * @return CommentResolver<Option<Comment>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return CommentResolver<Collection<int, Comment>>
     */
    public static function collection(string|array ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * One page of the records of the ids, the page the request asks for; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return CommentResolver<LengthAwarePaginator<int, Comment>>
     */
    public static function paginator(string|array ...$ids): self
    {
        return self::delegateTo(PaginatorResolver::byId(...$ids));
    }
}
