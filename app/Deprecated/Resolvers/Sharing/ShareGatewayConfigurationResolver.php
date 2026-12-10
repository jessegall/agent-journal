<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Sharing;

use App\Deprecated\Models\Support\JournalBuilder;
use App\Deprecated\Sharing\Models\ShareGatewayConfiguration;
use App\Deprecated\Support\IdList;
use App\Deprecated\Support\Resolver\Delegates\CollectionResolver;
use App\Deprecated\Support\Resolver\Delegates\OneResolver;
use App\Deprecated\Support\Resolver\Delegates\OptionResolver;
use App\Deprecated\Support\Resolver\Delegates\PaginatorResolver;
use App\Deprecated\Support\Resolver\Enums\ReadLock;
use App\Deprecated\Support\Resolver\ModelResolver;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ShareGatewayConfiguration records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ShareGatewayConfiguration>
 *
 * Written by php tools/refactor resolver-methods:
 *
 * @method ShareGatewayConfigurationResolver<T> byId(string $id)
 * @method ShareGatewayConfigurationResolver<T> byIds(list<string> $ids)
 * @method ShareGatewayConfigurationResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method ShareGatewayConfigurationResolver<T> ignoringMissing()
 * @method ShareGatewayConfigurationResolver<T> havingOpenEndpointsOf(string $runId)
 * @method ShareGatewayConfigurationResolver<T> havingEndpointsRunningOutside(string $runId)
 * @method ShareGatewayConfigurationResolver<T> defaultOtherThan(string $configurationId)
 * @method ShareGatewayConfigurationResolver<T> enabled()
 * @method ShareGatewayConfigurationResolver<T> reopenBatch()
 * @method ShareGatewayConfigurationResolver<T> forGateway(string $gatewayKey)
 * @method ShareGatewayConfigurationResolver<T> newestVersion()
 * @method ShareGatewayConfigurationResolver<T> markedDefault()
 * @method ShareGatewayConfigurationResolver<T> oldestFirst()
 * @method ShareGatewayConfigurationResolver<T> newestFirst()
 * @method ShareGatewayConfigurationResolver<T> createdBefore(CarbonImmutable $moment)
 * @method ShareGatewayConfigurationResolver<T> createdAfter(CarbonImmutable $moment)
 * @method ShareGatewayConfigurationResolver<T> updatedSince(CarbonImmutable $moment)
 * @method ShareGatewayConfigurationResolver<T> forShareGatewayOperation(string $shareGatewayOperationId)
 * @method ShareGatewayConfigurationResolver<T> forSharePreview(string $sharePreviewId)
 * @method ShareGatewayConfigurationResolver<T> forShare(string $shareId)
 *
 * @deprecated
 */
class ShareGatewayConfigurationResolver extends ModelResolver
{
    /**
     * @return class-string<ShareGatewayConfiguration>
     */
    public static function modelClass(): string
    {
        return ShareGatewayConfiguration::class;
    }

    /**
     * The record of the id; a missing one is refused by name.
     *
     * @return ShareGatewayConfigurationResolver<ShareGatewayConfiguration>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The record of the id, or none.
     *
     * @return ShareGatewayConfigurationResolver<Option<ShareGatewayConfiguration>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return ShareGatewayConfigurationResolver<Collection<int, ShareGatewayConfiguration>>
     */
    public static function collection(string|array ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * One page of the records of the ids, the page the request asks for; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return ShareGatewayConfigurationResolver<LengthAwarePaginator<int, ShareGatewayConfiguration>>
     */
    public static function paginator(string|array ...$ids): self
    {
        return self::delegateTo(PaginatorResolver::byId(...$ids));
    }

    /**
     * Every gateway revision, newest first, for the owner's gateway settings.
     *
     * @return ShareGatewayConfigurationResolver<list<ShareGatewayConfiguration>>
     */
    public static function allRevisions(): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readAllRevisions($query));
    }

    /**
     * @param  JournalBuilder<ShareGatewayConfiguration>  $query
     * @return list<ShareGatewayConfiguration>
     */
    private static function readAllRevisions(JournalBuilder $query): array
    {
        $revisions = $query->newestFirst()->get();

        return array_values($revisions->all());
    }

    /**
     * The gateway key of each of these configurations, by configuration id.
     *
     * @param  string|list<string>  ...$ids
     * @return ShareGatewayConfigurationResolver<array<string, string>>
     */
    public static function gatewayKeysFor(array|string ...$ids): self
    {
        $flatIds = IdList::flatten($ids);

        return self::reading(static fn (JournalBuilder $query) => self::readGatewayKeysFor($query, $flatIds));
    }

    /**
     * @param  JournalBuilder<ShareGatewayConfiguration>  $query
     * @param  string|list<string>  ...$ids
     * @return array<string, string>
     */
    private static function readGatewayKeysFor(JournalBuilder $query, array|string ...$ids): array
    {
        $flatIds = IdList::flatten($ids);

        $gatewayKeys = $query->whereKey($flatIds)->pluck('gateway_key', 'id')->all();

        return array_map(strval(...), $gatewayKeys);
    }
}
