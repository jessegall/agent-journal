<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing;

use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Sharing\Generated\SharePreviewResolverMakers;
use App\Sharing\Exceptions\SharePreviewRefused;
use App\Sharing\Models\SharePreview;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordResolver;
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
 * @implements ResolvesRecordsContract<SharePreview>
 *
 * @method static ScopedRecords<SharePreview, SharePreviewResolver<SharePreview> & RecordResolver<SharePreview>, SharePreviewResolver<Option<SharePreview>> & OptionResolver<SharePreview>, SharePreviewResolver<Collection<int, SharePreview>> & CollectionResolver<SharePreview>, SharePreviewResolver<LengthAwarePaginator<int, SharePreview>> & PaginatorResolver<SharePreview>> of(string $previewId)
 * @method static ScopedRecords<SharePreview, SharePreviewResolver<SharePreview> & RecordResolver<SharePreview>, SharePreviewResolver<Option<SharePreview>> & OptionResolver<SharePreview>, SharePreviewResolver<Collection<int, SharePreview>> & CollectionResolver<SharePreview>, SharePreviewResolver<LengthAwarePaginator<int, SharePreview>> & PaginatorResolver<SharePreview>> for(string $previewId)
 */
class SharePreviewResolver extends ModelResolver implements ResolvesRecordsContract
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
}
