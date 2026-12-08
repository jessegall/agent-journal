<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing;

use App\Models\Support\JournalBuilder;
use App\Resolvers\Sharing\Concerns\SharePreviewResolverIdeSupport;
use App\Resolvers\Sharing\Scopes\SharePreviewResolverScopes;
use App\Sharing\Exceptions\SharePreviewRefused;
use App\Sharing\Models\SharePreview;
use App\Support\Data\RecordIdentity;
use App\Support\Resolver\ModelResolver;
use Exception;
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
    use SharePreviewResolverIdeSupport;
    use SharePreviewResolverScopes;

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
