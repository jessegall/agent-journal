<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing;

use App\Sharing\Exceptions\GatewayLeaseRefused;
use App\Sharing\Models\Share;
use App\Sharing\Models\ShareGatewayConfiguration;
use App\Sharing\Models\ShareGatewayEndpoint;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ShareGatewayEndpoint records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ShareGatewayEndpoint>
 *
 * @method ShareGatewayEndpointResolver one(string $id)
 * @method ShareGatewayEndpointResolver option(string $id)
 * @method ShareGatewayEndpointResolver collection(string ...$ids)
 * @method ShareGatewayEndpointResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection runningFor(ShareGatewayConfiguration $configuration, string $runId)
 * @method ScopedRecordSelection runningForOtherRuns(string $runId)
 * @method ScopedRecordSelection openForRun(string $runId)
 * @method ScopedRecordSelection forConfigurationVersionAndRun(string $configurationId, int $version, string $runId)
 * @method ShareGatewayEndpointResolver hasAnyRunningFor(ShareGatewayConfiguration $configuration)
 * @method ShareGatewayEndpointResolver nextVersionFor(ShareGatewayConfiguration $configuration)
 * @method ScopedRecordSelection newestRunningFor(string $configurationId)
 */
class ShareGatewayEndpointResolver extends ModelResolver
{
    /**
     * @return class-string<ShareGatewayEndpoint>
     */
    public static function modelClass(): string
    {
        return ShareGatewayEndpoint::class;
    }

    /**
     * The run's running endpoint of the configuration, newest version first and locked, if it has one.
     *
     * @return ScopedRecordSelection<ShareGatewayEndpoint>
     */
    protected static function scopeRunningFor(ShareGatewayConfiguration $configuration, string $runId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofConfiguration($configuration->id)->ofRun($runId)->stillRunning()
            ->newestVersionFirst());
    }

    /**
     * The endpoints other runs opened that still count as running, locked for a change.
     *
     * @return ScopedRecordSelection<ShareGatewayEndpoint>
     */
    protected static function scopeRunningForOtherRuns(string $runId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->notOfRun($runId)->stillRunning());
    }

    /**
     * The run's open endpoints, whose health its supervisor checks.
     *
     * @return ScopedRecordSelection<ShareGatewayEndpoint>
     */
    protected static function scopeOpenForRun(string $runId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->ofRun($runId)
            ->open()
            ->oldestFirst()
            ->limit(Share::LIVE_LIMIT));
    }

    /**
     * The endpoint version of the configuration, locked, while the run holds it.
     *
     * @return ScopedRecordSelection<ShareGatewayEndpoint>
     */
    protected static function scopeForConfigurationVersionAndRun(string $configurationId, int $version, string $runId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->ofConfiguration($configurationId)
            ->atVersion($version)
            ->ofRun($runId))
            ->refusing(GatewayLeaseRefused::forEndpoint($configurationId, $version));
    }

    /**
     * Whether any endpoint version of the configuration is opening or open, under any run.
     *
     * @return ShareGatewayEndpointResolver<bool>
     */
    protected static function scopeHasAnyRunningFor(ShareGatewayConfiguration $configuration): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readHasAnyRunningFor($query, $configuration));
    }

    /**
     * @param  JournalBuilder<ShareGatewayEndpoint>  $query
     */
    private static function readHasAnyRunningFor(JournalBuilder $query, ShareGatewayConfiguration $configuration): bool
    {
        return $query->ofConfiguration($configuration->id)->stillRunning()->exists();
    }

    /**
     * The number the configuration's next endpoint takes.
     *
     * @return ShareGatewayEndpointResolver<int>
     */
    protected static function scopeNextVersionFor(ShareGatewayConfiguration $configuration): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readNextVersionFor($query, $configuration));
    }

    /**
     * @param  JournalBuilder<ShareGatewayEndpoint>  $query
     */
    private static function readNextVersionFor(JournalBuilder $query, ShareGatewayConfiguration $configuration): int
    {
        return (int) $query->ofConfiguration($configuration->id)->max('endpoint_version') + 1;
    }

    /**
     * The revision's running endpoints, the newest version first.
     *
     * @return ScopedRecordSelection<ShareGatewayEndpoint>
     */
    protected static function scopeNewestRunningFor(string $configurationId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->ofConfiguration($configurationId)
            ->stillRunning()
            ->newestVersionFirst());
    }
}
