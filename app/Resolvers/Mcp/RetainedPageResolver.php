<?php

declare(strict_types=1);

namespace App\Resolvers\Mcp;

use App\Mcp\Models\RetainedPage;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Carbon\CarbonImmutable;

/**
 * The RetainedPage records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, RetainedPage>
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
    public static function unexpiredWithId(string $pageId, CarbonImmutable $moment): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($pageId)->unexpiredAt($moment));
    }
}
