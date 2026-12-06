<?php

declare(strict_types=1);

namespace App\Resolvers\Mcp;

use App\Mcp\Models\RetainedPage;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Mcp\Generated\RetainedPageResolverMakers;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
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
 * @implements SubjectResolver<RetainedPage>
 *
 * @method static RetainedPageResolver<RetainedPage> & RecordResolver<RetainedPage> oneById(string $id)
 * @method static RetainedPageResolver<Option<RetainedPage>> & OptionResolver<RetainedPage> optionalById(string $id)
 * @method static RetainedPageResolver<Collection<int, RetainedPage>> & CollectionResolver<RetainedPage> manyById(string ...$ids)
 * @method static RetainedPageResolver<LengthAwarePaginator<int, RetainedPage>> & PaginatorResolver<RetainedPage> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecordSelection<RetainedPage, RetainedPageResolver<RetainedPage> & RecordResolver<RetainedPage>, RetainedPageResolver<Option<RetainedPage>> & OptionResolver<RetainedPage>, RetainedPageResolver<Collection<int, RetainedPage>> & CollectionResolver<RetainedPage>, RetainedPageResolver<LengthAwarePaginator<int, RetainedPage>> & PaginatorResolver<RetainedPage>> unexpiredWithId(string $pageId, CarbonImmutable $moment)
 */
class RetainedPageResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use RetainedPageResolverMakers<T>
     */
    use RetainedPageResolverMakers;

    /**
     * The retained page when it has not expired at the moment.
     *
     * @return ScopedRecordSelection<RetainedPage, RetainedPageResolver<RetainedPage> & RecordResolver<RetainedPage>, RetainedPageResolver<Option<RetainedPage>> & OptionResolver<RetainedPage>, RetainedPageResolver<Collection<int, RetainedPage>> & CollectionResolver<RetainedPage>, RetainedPageResolver<LengthAwarePaginator<int, RetainedPage>> & PaginatorResolver<RetainedPage>>
     */
    protected static function scopeUnexpiredWithId(string $pageId, CarbonImmutable $moment): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($pageId)->unexpiredAt($moment));
    }
}
