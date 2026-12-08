<?php

declare(strict_types=1);

namespace Domain\Comments\Resolvers;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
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

    /**
     * These comments with their anchors.
     *
     * @param  list<string>  $ids
     * @return ScopedRecordSelection<Comment>
     */
    public static function amongWithAnchors(array $ids): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($ids)->with('anchor'));
    }

    /**
     * These comments with only the record each is on.
     *
     * @param  list<string>  $ids
     * @return ScopedRecordSelection<Comment>
     */
    public static function amongWithTargets(array $ids): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->whereKey($ids)
            ->select(['id', 'target_type', 'target_id']));
    }

    /**
     * The first comments on the record, oldest first, with their anchors.
     *
     * @return ScopedRecordSelection<Comment>
     */
    public static function onTarget(string $type, string $id, int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->onTarget($type, $id)
            ->with('anchor')
            ->limit($limit));
    }

    /**
     * The comments on the record after this one, oldest first, with their anchors.
     *
     * @return ScopedRecordSelection<Comment>
     */
    public static function onTargetAfter(string $type, string $id, string $afterId, int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->onTarget($type, $id)
            ->with('anchor')
            ->where('id', '>', $afterId)
            ->limit($limit));
    }

    /**
     * The comment with this id on the record, with its anchor.
     *
     * @return ScopedRecordSelection<Comment>
     */
    public static function onTargetWithId(string $type, string $id, string $commentId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->onTarget($type, $id)
            ->with('anchor')
            ->whereKey($commentId));
    }
}
