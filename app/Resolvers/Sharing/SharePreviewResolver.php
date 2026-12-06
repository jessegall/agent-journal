<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing;

use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Sharing\Generated\SharePreviewResolverMakers;
use App\Sharing\Exceptions\SharePreviewRefused;
use App\Sharing\Models\SharePreview;
use App\Support\Data\RecordIdentity;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecords;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The SharePreview records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in SharePreviewResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<SharePreview>
 *
 * @method static SharePreviewResolver<SharePreview> & RecordResolver<SharePreview> oneById(string $id)
 * @method static SharePreviewResolver<Option<SharePreview>> & OptionResolver<SharePreview> optionalById(string $id)
 * @method static SharePreviewResolver<Collection<int, SharePreview>> & CollectionResolver<SharePreview> manyById(string ...$ids)
 * @method static SharePreviewResolver<LengthAwarePaginator<int, SharePreview>> & PaginatorResolver<SharePreview> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecords<SharePreview, SharePreviewResolver<SharePreview> & RecordResolver<SharePreview>, SharePreviewResolver<Option<SharePreview>> & OptionResolver<SharePreview>, SharePreviewResolver<Collection<int, SharePreview>> & CollectionResolver<SharePreview>, SharePreviewResolver<LengthAwarePaginator<int, SharePreview>> & PaginatorResolver<SharePreview>> of(string $previewId)
 * @method static ScopedRecords<SharePreview, SharePreviewResolver<SharePreview> & RecordResolver<SharePreview>, SharePreviewResolver<Option<SharePreview>> & OptionResolver<SharePreview>, SharePreviewResolver<Collection<int, SharePreview>> & CollectionResolver<SharePreview>, SharePreviewResolver<LengthAwarePaginator<int, SharePreview>> & PaginatorResolver<SharePreview>> for(string $previewId)
 * @method static SharePreviewResolver<Option<SharePreview>> openFor(string $ownerUserId, RecordIdentity $root)
 */
class SharePreviewResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use SharePreviewResolverMakers<T>
     */
    use SharePreviewResolverMakers;

    /**
     * The preview of this id, read without a lock to learn which configuration to lock first.
     *
     * @return ScopedRecords<SharePreview, SharePreviewResolver<SharePreview> & RecordResolver<SharePreview>, SharePreviewResolver<Option<SharePreview>> & OptionResolver<SharePreview>, SharePreviewResolver<Collection<int, SharePreview>> & CollectionResolver<SharePreview>, SharePreviewResolver<LengthAwarePaginator<int, SharePreview>> & PaginatorResolver<SharePreview>>
     */
    protected static function scopeOf(string $previewId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($previewId))
            ->refusing(SharePreviewRefused::unknown($previewId));
    }

    /**
     * The preview of this id, locked until the transaction ends so it is consumed once.
     *
     * @return ScopedRecords<SharePreview, SharePreviewResolver<SharePreview> & RecordResolver<SharePreview>, SharePreviewResolver<Option<SharePreview>> & OptionResolver<SharePreview>, SharePreviewResolver<Collection<int, SharePreview>> & CollectionResolver<SharePreview>, SharePreviewResolver<LengthAwarePaginator<int, SharePreview>> & PaginatorResolver<SharePreview>>
     */
    protected static function scopeFor(string $previewId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->whereKey($previewId))
            ->refusing(SharePreviewRefused::unknown($previewId));
    }

    /**
     * The owner's newest preview of the root that is neither used nor expired, if there is one.
     *
     * @return SharePreviewResolver<Option<SharePreview>>
     */
    protected static function scopeOpenFor(string $ownerUserId, RecordIdentity $root): self
    {
        return new self(static fn (JournalBuilder $query) => self::readOpenFor($query, $ownerUserId, $root));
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
}
