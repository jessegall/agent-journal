<?php

declare(strict_types=1);

namespace Domain\Comments\Resolvers;

use App\Support\Resolver\ModelResolver;
use Domain\Comments\Models\Comment;
use Domain\Comments\Resolvers\Concerns\CommentResolverIdeSupport;
use Domain\Comments\Resolvers\Scopes\CommentResolverScopes;
use PhpOption\Option;
use Illuminate\Support\Collection;
use App\Support\Resolver\Enums\ReadLock;
use App\Support\Data\RecordIdentity;
use App\Support\IdListPage;
use App\Actors\ActorReference;
use Carbon\CarbonImmutable;

/**
 * The Comment records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Comment>
 *
 * Written by php tools/refactor resolver-methods:
 * @method static CommentResolver<Comment> one(string $id)
 * @method static CommentResolver<Option<Comment>> option(string $id)
 * @method static CommentResolver<Collection<int, Comment>> collection(string|iterable ...$ids)
 * @method CommentResolver<T> byId(string $id)
 * @method CommentResolver<T> byIds(list<string> $ids)
 * @method CommentResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method CommentResolver<T> ignoringMissing()
 * @method CommentResolver<T> onTargetIdPage(RecordIdentity $target, IdListPage $page)
 * @method CommentResolver<T> publicExcerpts(RecordIdentity $parent, Option $cursor, int $characters, int $count)
 * @method CommentResolver<T> submittedAs(ActorReference $author, string $key)
 * @method CommentResolver<T> createdBefore(CarbonImmutable $moment)
 * @method CommentResolver<T> createdAfter(CarbonImmutable $moment)
 * @method CommentResolver<T> oldestFirst()
 * @method CommentResolver<T> newestFirst()
 * @method CommentResolver<T> updatedSince(CarbonImmutable $moment)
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
}
