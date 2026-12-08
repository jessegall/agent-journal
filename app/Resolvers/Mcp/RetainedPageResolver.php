<?php

declare(strict_types=1);

namespace App\Resolvers\Mcp;

use App\Mcp\Models\RetainedPage;
use App\Models\Support\JournalBuilder;
use App\Resolvers\Mcp\Scopes\RetainedPageResolverScopes;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use PhpOption\Option;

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
    use RetainedPageResolverScopes;

    /**
     * @return class-string<RetainedPage>
     */
    public static function modelClass(): string
    {
        return RetainedPage::class;
    }

    /**
     * The RetainedPage of the id; a missing one is refused by name.
     *
     * @return RetainedPageResolver<RetainedPage>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The RetainedPage of the id, or none.
     *
     * @return RetainedPageResolver<Option<RetainedPage>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every RetainedPage of the ids, in key order; a missing one is refused by name.
     *
     * @return RetainedPageResolver<Collection<int, RetainedPage>>
     */
    public static function collection(string ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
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
