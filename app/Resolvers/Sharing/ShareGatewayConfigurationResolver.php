<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing;

use App\Models\Support\JournalBuilder;
use App\Resolvers\Sharing\Scopes\ShareGatewayConfigurationResolverScopes;
use App\Sharing\Exceptions\ShareGatewayUnavailable;
use App\Sharing\Models\ShareGatewayConfiguration;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Support\Collection;
use PhpOption\Option;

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
    use ShareGatewayConfigurationResolverScopes;

    /**
     * @return class-string<ShareGatewayConfiguration>
     */
    public static function modelClass(): string
    {
        return ShareGatewayConfiguration::class;
    }

    /**
     * The ShareGatewayConfiguration of the id; a missing one is refused by name.
     *
     * @return ShareGatewayConfigurationResolver<ShareGatewayConfiguration>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The ShareGatewayConfiguration of the id, or none.
     *
     * @return ShareGatewayConfigurationResolver<Option<ShareGatewayConfiguration>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every ShareGatewayConfiguration of the ids, in key order; a missing one is refused by name.
     *
     * @return ShareGatewayConfigurationResolver<Collection<int, ShareGatewayConfiguration>>
     */
    public static function collection(string ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * The configurations with an open endpoint the run started, with their running endpoints.
     *
     * @return ScopedRecordSelection<ShareGatewayConfiguration>
     */
    public static function withOpenEndpointsOf(string $runId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->withOpenEndpointsOf($runId)->with('runningEndpoints'));
    }

    /**
     * The configurations with a running endpoint another run started, with their running endpoints.
     *
     * @return ScopedRecordSelection<ShareGatewayConfiguration>
     */
    public static function withEndpointsRunningOutside(string $runId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->withEndpointsRunningOutside($runId)->with('runningEndpoints'));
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
     * @param  list<string>  $ids
     * @return ShareGatewayConfigurationResolver<array<string, string>>
     */
    public static function gatewayKeysFor(array $ids): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readGatewayKeysFor($query, $ids));
    }

    /**
     * @param  JournalBuilder<ShareGatewayConfiguration>  $query
     * @param  list<string>  $ids
     * @return array<string, string>
     */
    private static function readGatewayKeysFor(JournalBuilder $query, array $ids): array
    {
        $gatewayKeys = $query->whereKey($ids)->pluck('gateway_key', 'id')->all();

        return array_map(strval(...), $gatewayKeys);
    }

    /**
     * The number the gateway's next settings revision takes.
     *
     * @return ShareGatewayConfigurationResolver<int>
     */
    public static function nextVersionFor(string $gatewayKey): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readNextVersionFor($query, $gatewayKey));
    }

    /**
     * @param  JournalBuilder<ShareGatewayConfiguration>  $query
     */
    private static function readNextVersionFor(JournalBuilder $query, string $gatewayKey): int
    {
        return (int) $query->forGateway($gatewayKey)->max('configuration_version') + 1;
    }

    /**
     * The key of the gateway this configuration uses.
     *
     * @return ShareGatewayConfigurationResolver<string>
     */
    public static function gatewayKeyFor(string $configurationId): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readGatewayKeyFor($query, $configurationId));
    }

    /**
     * @param  JournalBuilder<ShareGatewayConfiguration>  $query
     */
    private static function readGatewayKeyFor(JournalBuilder $query, string $configurationId): string
    {
        return $query->findOrFail($configurationId)->gateway_key;
    }
}
