<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing;

use App\Models\Support\JournalBuilder;
use App\Resolvers\Sharing\Scopes\SharePreviewResolverScopes;
use App\Sharing\Exceptions\SharePreviewRefused;
use App\Sharing\Models\SharePreview;
use App\Support\Data\RecordIdentity;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use Exception;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The SharePreview records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, SharePreview>
 */
class SharePreviewResolver extends ModelResolver
{
    use SharePreviewResolverScopes;

    /**
     * @return class-string<SharePreview>
     */
    public static function modelClass(): string
    {
        return SharePreview::class;
    }

    /**
     * The SharePreview of the id; a missing one is refused by name.
     *
     * @return SharePreviewResolver<SharePreview>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The SharePreview of the id, or none.
     *
     * @return SharePreviewResolver<Option<SharePreview>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every SharePreview of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return SharePreviewResolver<Collection<int, SharePreview>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * The owner's newest preview of the root that is neither used nor expired, if there is one.
     *
     * @return SharePreviewResolver<Option<SharePreview>>
     */
    public static function openFor(string $ownerUserId, RecordIdentity $root): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readOpenFor($query, $ownerUserId, $root));
    }

    /**
     * @param  JournalBuilder<SharePreview>  $query
     * @return Option<SharePreview>
     */
    private static function readOpenFor(JournalBuilder $query, string $ownerUserId, RecordIdentity $root): Option
    {
        $sharePreview = $query->ownedBy($ownerUserId)->ofRoot($root)->stillOpen()->newestFirst()->first();

        return Option::fromValue(
            $sharePreview,
        );
    }

    protected static function missing(string $id): Exception
    {
        return SharePreviewRefused::unknown($id);
    }
}
