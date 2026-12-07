<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing;

use App\Sharing\Exceptions\SharePreviewRefused;
use App\Sharing\Models\SharePreview;
use App\Support\Data\RecordIdentity;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The SharePreview records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, SharePreview>
 *
 * @method SharePreviewResolver<SharePreview> one(string $id)
 * @method SharePreviewResolver<Option<SharePreview>> option(string $id)
 * @method SharePreviewResolver collection(string ...$ids)
 * @method SharePreviewResolver paginator(RecordPage $page, string ...$ids)
 * @method SharePreviewResolver<Option<SharePreview>> openFor(string $ownerUserId, RecordIdentity $root)
 *
 * @phpstan-method SharePreviewResolver<Collection<int, SharePreview>> collection(string ...$ids)
 * @phpstan-method SharePreviewResolver<LengthAwarePaginator<int, SharePreview>> paginator(RecordPage $page, string ...$ids)
 */
class SharePreviewResolver extends ModelResolver
{
    /**
     * @return class-string<SharePreview>
     */
    public static function modelClass(): string
    {
        return SharePreview::class;
    }

    /**
     * The owner's newest preview of the root that is neither used nor expired, if there is one.
     *
     * @return SharePreviewResolver<Option<SharePreview>>
     */
    protected static function scopeOpenFor(string $ownerUserId, RecordIdentity $root): self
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
