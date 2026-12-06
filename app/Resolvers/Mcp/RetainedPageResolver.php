<?php

declare(strict_types=1);

namespace App\Resolvers\Mcp;

use App\Mcp\Models\RetainedPage;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Mcp\Generated\RetainedPageResolverMakers;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\ScopedRecords;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The RetainedPage records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in RetainedPageResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<RetainedPage>
 *
 * @method static ScopedRecords<RetainedPage, RetainedPageResolver<RetainedPage> & RecordResolver<RetainedPage>, RetainedPageResolver<Option<RetainedPage>> & OptionResolver<RetainedPage>, RetainedPageResolver<Collection<int, RetainedPage>> & CollectionResolver<RetainedPage>, RetainedPageResolver<LengthAwarePaginator<int, RetainedPage>> & PaginatorResolver<RetainedPage>> unexpiredWithId(string $pageId, CarbonImmutable $moment)
 */
class RetainedPageResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use RetainedPageResolverMakers<T>
     */
    use RetainedPageResolverMakers;

    /**
     * The retained page when it has not expired at the moment.
     *
     * @return ScopedRecords<RetainedPage, RetainedPageResolver<RetainedPage> & RecordResolver<RetainedPage>, RetainedPageResolver<Option<RetainedPage>> & OptionResolver<RetainedPage>, RetainedPageResolver<Collection<int, RetainedPage>> & CollectionResolver<RetainedPage>, RetainedPageResolver<LengthAwarePaginator<int, RetainedPage>> & PaginatorResolver<RetainedPage>>
     */
    protected static function scopeUnexpiredWithId(string $pageId, CarbonImmutable $moment): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($pageId)->unexpiredAt($moment));
    }
}
