<?php

declare(strict_types=1);

namespace Domain\Comments\Resolvers;

use App\Models\Support\JournalBuilder;
use App\Support\IdList;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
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

    /**
     * These comments with their anchors.
     *
     * @param  string|list<string>  ...$ids
     * @return ScopedRecordSelection<Comment>
     */
    public static function amongWithAnchors(array|string ...$ids): ScopedRecordSelection
    {
        return self::amongWith('anchor', ...$ids);
    }

    /**
     * These comments with only the record each is on.
     *
     * @param  string|list<string>  ...$ids
     * @return ScopedRecordSelection<Comment>
     */
    public static function amongWithTargets(array|string ...$ids): ScopedRecordSelection
    {
        $flatIds = IdList::flatten($ids);

        return self::withScope(static fn (JournalBuilder $query) => $query
            ->whereKey($flatIds)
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
