<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing;

use App\Models\Support\JournalBuilder;
use App\Resolvers\Sharing\Concerns\ShareGatewayConfigurationResolverIdeSupport;
use App\Resolvers\Sharing\Scopes\ShareGatewayConfigurationResolverScopes;
use App\Sharing\Exceptions\ShareGatewayUnavailable;
use App\Sharing\Models\ShareGatewayConfiguration;
use App\Support\IdList;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;

/**
 * The ShareGatewayConfiguration records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ShareGatewayConfiguration>
 */
class ShareGatewayConfigurationResolver extends ModelResolver
{
    use ShareGatewayConfigurationResolverIdeSupport;
    use ShareGatewayConfigurationResolverScopes;

    /**
     * The configurations with a running endpoint another run started, with their running endpoints.
     *
     * @return ScopedRecordSelection<ShareGatewayConfiguration>
     */
    public static function withEndpointsRunningOutside(string $runId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->havingEndpointsRunningOutside($runId)->with('runningEndpoints'));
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

    /**
     * The enabled configuration of this id.
     *
     * @return ScopedRecordSelection<ShareGatewayConfiguration>
     */
    public static function enabledWithId(string $configurationId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->enabled()
            ->whereKey($configurationId))
            ->refusing(ShareGatewayUnavailable::forConfiguration($configurationId));
    }
}
