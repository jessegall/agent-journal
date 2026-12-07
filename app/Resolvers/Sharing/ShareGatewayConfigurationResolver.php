<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing;

use App\Sharing\Exceptions\ShareGatewayUnavailable;
use App\Sharing\Models\ShareGatewayConfiguration;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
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
 * @method ShareGatewayConfigurationResolver<ShareGatewayConfiguration> one(string $id)
 * @method ShareGatewayConfigurationResolver<Option<ShareGatewayConfiguration>> option(string $id)
 * @method ShareGatewayConfigurationResolver collection(string ...$ids)
 * @method ShareGatewayConfigurationResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection withOpenEndpointsOf(string $runId)
 * @method ScopedRecordSelection withEndpointsRunningOutside(string $runId)
 * @method ScopedRecordSelection enabledWithId(string $configurationId)
 * @method ShareGatewayConfigurationResolver<list<ShareGatewayConfiguration>> allRevisions()
 * @method ShareGatewayConfigurationResolver gatewayKeysFor(list $ids)
 * @method ShareGatewayConfigurationResolver<int> nextVersionFor(string $gatewayKey)
 * @method ShareGatewayConfigurationResolver<string> gatewayKeyFor(string $configurationId)
 *
 * @phpstan-method ShareGatewayConfigurationResolver<Collection<int, ShareGatewayConfiguration>> collection(string ...$ids)
 * @phpstan-method ShareGatewayConfigurationResolver<LengthAwarePaginator<int, ShareGatewayConfiguration>> paginator(RecordPage $page, string ...$ids)
 * @phpstan-method ShareGatewayConfigurationResolver<array<string, string>> gatewayKeysFor(list $ids)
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
     * The configurations with an open endpoint the run started, with their running endpoints.
     *
     * @return ScopedRecordSelection<ShareGatewayConfiguration>
     */
    protected static function scopeWithOpenEndpointsOf(string $runId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->withOpenEndpointsOf($runId)->with('runningEndpoints'));
    }

    /**
     * The configurations with a running endpoint another run started, with their running endpoints.
     *
     * @return ScopedRecordSelection<ShareGatewayConfiguration>
     */
    protected static function scopeWithEndpointsRunningOutside(string $runId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->withEndpointsRunningOutside($runId)->with('runningEndpoints'));
    }

    /**
     * The enabled configuration of this id.
     *
     * @return ScopedRecordSelection<ShareGatewayConfiguration>
     */
    protected static function scopeEnabledWithId(string $configurationId): ScopedRecordSelection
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
    protected static function scopeAllRevisions(): self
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
    protected static function scopeGatewayKeysFor(array $ids): self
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
    protected static function scopeNextVersionFor(string $gatewayKey): self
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
    protected static function scopeGatewayKeyFor(string $configurationId): self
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
