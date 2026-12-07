<?php

declare(strict_types=1);

namespace App\Resolvers\Mcp;

use App\Mcp\Models\RetainedPage;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The RetainedPage records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, RetainedPage>
 *
 * @method RetainedPageResolver<RetainedPage> one(string $id)
 * @method RetainedPageResolver<Option<RetainedPage>> option(string $id)
 * @method RetainedPageResolver collection(string ...$ids)
 * @method RetainedPageResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection unexpiredWithId(string $pageId, CarbonImmutable $moment)
 *
 * @phpstan-method RetainedPageResolver<Collection<int, RetainedPage>> collection(string ...$ids)
 * @phpstan-method RetainedPageResolver<LengthAwarePaginator<int, RetainedPage>> paginator(RecordPage $page, string ...$ids)
 */
class RetainedPageResolver extends ModelResolver
{
    /**
     * @return class-string<RetainedPage>
     */
    public static function modelClass(): string
    {
        return RetainedPage::class;
    }

    /**
     * The retained page when it has not expired at the moment.
     *
     * @return ScopedRecordSelection<RetainedPage>
     */
    protected static function scopeUnexpiredWithId(string $pageId, CarbonImmutable $moment): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($pageId)->unexpiredAt($moment));
    }
}
