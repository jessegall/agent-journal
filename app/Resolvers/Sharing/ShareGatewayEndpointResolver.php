<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing;

use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Sharing\Generated\ShareGatewayEndpointResolverMakers;
use App\Sharing\Exceptions\GatewayLeaseRefused;
use App\Sharing\Models\Share;
use App\Sharing\Models\ShareGatewayConfiguration;
use App\Sharing\Models\ShareGatewayEndpoint;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ShareGatewayEndpoint records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in ShareGatewayEndpointResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<ShareGatewayEndpoint>
 *
 * @method static ShareGatewayEndpointResolver<ShareGatewayEndpoint> & RecordResolver<ShareGatewayEndpoint> oneById(string $id)
 * @method static ShareGatewayEndpointResolver<Option<ShareGatewayEndpoint>> & OptionResolver<ShareGatewayEndpoint> optionalById(string $id)
 * @method static ShareGatewayEndpointResolver<Collection<int, ShareGatewayEndpoint>> & CollectionResolver<ShareGatewayEndpoint> manyById(string ...$ids)
 * @method static ShareGatewayEndpointResolver<LengthAwarePaginator<int, ShareGatewayEndpoint>> & PaginatorResolver<ShareGatewayEndpoint> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecordSelection<ShareGatewayEndpoint, ShareGatewayEndpointResolver<ShareGatewayEndpoint> & RecordResolver<ShareGatewayEndpoint>, ShareGatewayEndpointResolver<Option<ShareGatewayEndpoint>> & OptionResolver<ShareGatewayEndpoint>, ShareGatewayEndpointResolver<Collection<int, ShareGatewayEndpoint>> & CollectionResolver<ShareGatewayEndpoint>, ShareGatewayEndpointResolver<LengthAwarePaginator<int, ShareGatewayEndpoint>> & PaginatorResolver<ShareGatewayEndpoint>> runningFor(ShareGatewayConfiguration $configuration, string $runId)
 * @method static ScopedRecordSelection<ShareGatewayEndpoint, ShareGatewayEndpointResolver<ShareGatewayEndpoint> & RecordResolver<ShareGatewayEndpoint>, ShareGatewayEndpointResolver<Option<ShareGatewayEndpoint>> & OptionResolver<ShareGatewayEndpoint>, ShareGatewayEndpointResolver<Collection<int, ShareGatewayEndpoint>> & CollectionResolver<ShareGatewayEndpoint>, ShareGatewayEndpointResolver<LengthAwarePaginator<int, ShareGatewayEndpoint>> & PaginatorResolver<ShareGatewayEndpoint>> runningForOtherRuns(string $runId)
 * @method static ScopedRecordSelection<ShareGatewayEndpoint, ShareGatewayEndpointResolver<ShareGatewayEndpoint> & RecordResolver<ShareGatewayEndpoint>, ShareGatewayEndpointResolver<Option<ShareGatewayEndpoint>> & OptionResolver<ShareGatewayEndpoint>, ShareGatewayEndpointResolver<Collection<int, ShareGatewayEndpoint>> & CollectionResolver<ShareGatewayEndpoint>, ShareGatewayEndpointResolver<LengthAwarePaginator<int, ShareGatewayEndpoint>> & PaginatorResolver<ShareGatewayEndpoint>> openForRun(string $runId)
 * @method static ScopedRecordSelection<ShareGatewayEndpoint, ShareGatewayEndpointResolver<ShareGatewayEndpoint> & RecordResolver<ShareGatewayEndpoint>, ShareGatewayEndpointResolver<Option<ShareGatewayEndpoint>> & OptionResolver<ShareGatewayEndpoint>, ShareGatewayEndpointResolver<Collection<int, ShareGatewayEndpoint>> & CollectionResolver<ShareGatewayEndpoint>, ShareGatewayEndpointResolver<LengthAwarePaginator<int, ShareGatewayEndpoint>> & PaginatorResolver<ShareGatewayEndpoint>> forConfigurationVersionAndRun(string $configurationId, int $version, string $runId)
 * @method static ShareGatewayEndpointResolver<bool> hasAnyRunningFor(ShareGatewayConfiguration $configuration)
 * @method static ShareGatewayEndpointResolver<int> nextVersionFor(ShareGatewayConfiguration $configuration)
 * @method static ScopedRecordSelection<ShareGatewayEndpoint, ShareGatewayEndpointResolver<ShareGatewayEndpoint> & RecordResolver<ShareGatewayEndpoint>, ShareGatewayEndpointResolver<Option<ShareGatewayEndpoint>> & OptionResolver<ShareGatewayEndpoint>, ShareGatewayEndpointResolver<Collection<int, ShareGatewayEndpoint>> & CollectionResolver<ShareGatewayEndpoint>, ShareGatewayEndpointResolver<LengthAwarePaginator<int, ShareGatewayEndpoint>> & PaginatorResolver<ShareGatewayEndpoint>> newestRunningFor(string $configurationId)
 */
class ShareGatewayEndpointResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use ShareGatewayEndpointResolverMakers<T>
     */
    use ShareGatewayEndpointResolverMakers;

    /**
     * The run's running endpoint of the configuration, newest version first and locked, if it has one.
     *
     * @return ScopedRecordSelection<ShareGatewayEndpoint, ShareGatewayEndpointResolver<ShareGatewayEndpoint> & RecordResolver<ShareGatewayEndpoint>, ShareGatewayEndpointResolver<Option<ShareGatewayEndpoint>> & OptionResolver<ShareGatewayEndpoint>, ShareGatewayEndpointResolver<Collection<int, ShareGatewayEndpoint>> & CollectionResolver<ShareGatewayEndpoint>, ShareGatewayEndpointResolver<LengthAwarePaginator<int, ShareGatewayEndpoint>> & PaginatorResolver<ShareGatewayEndpoint>>
     */
    protected static function scopeRunningFor(ShareGatewayConfiguration $configuration, string $runId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofConfiguration($configuration->id)->ofRun($runId)->stillRunning()
            ->newestVersionFirst());
    }

    /**
     * The endpoints other runs opened that still count as running, locked for a change.
     *
     * @return ScopedRecordSelection<ShareGatewayEndpoint, ShareGatewayEndpointResolver<ShareGatewayEndpoint> & RecordResolver<ShareGatewayEndpoint>, ShareGatewayEndpointResolver<Option<ShareGatewayEndpoint>> & OptionResolver<ShareGatewayEndpoint>, ShareGatewayEndpointResolver<Collection<int, ShareGatewayEndpoint>> & CollectionResolver<ShareGatewayEndpoint>, ShareGatewayEndpointResolver<LengthAwarePaginator<int, ShareGatewayEndpoint>> & PaginatorResolver<ShareGatewayEndpoint>>
     */
    protected static function scopeRunningForOtherRuns(string $runId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->notOfRun($runId)->stillRunning());
    }

    /**
     * The run's open endpoints, whose health its supervisor checks.
     *
     * @return ScopedRecordSelection<ShareGatewayEndpoint, ShareGatewayEndpointResolver<ShareGatewayEndpoint> & RecordResolver<ShareGatewayEndpoint>, ShareGatewayEndpointResolver<Option<ShareGatewayEndpoint>> & OptionResolver<ShareGatewayEndpoint>, ShareGatewayEndpointResolver<Collection<int, ShareGatewayEndpoint>> & CollectionResolver<ShareGatewayEndpoint>, ShareGatewayEndpointResolver<LengthAwarePaginator<int, ShareGatewayEndpoint>> & PaginatorResolver<ShareGatewayEndpoint>>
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
     * @return ScopedRecordSelection<ShareGatewayEndpoint, ShareGatewayEndpointResolver<ShareGatewayEndpoint> & RecordResolver<ShareGatewayEndpoint>, ShareGatewayEndpointResolver<Option<ShareGatewayEndpoint>> & OptionResolver<ShareGatewayEndpoint>, ShareGatewayEndpointResolver<Collection<int, ShareGatewayEndpoint>> & CollectionResolver<ShareGatewayEndpoint>, ShareGatewayEndpointResolver<LengthAwarePaginator<int, ShareGatewayEndpoint>> & PaginatorResolver<ShareGatewayEndpoint>>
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
     * @return ScopedRecordSelection<ShareGatewayEndpoint, ShareGatewayEndpointResolver<ShareGatewayEndpoint> & RecordResolver<ShareGatewayEndpoint>, ShareGatewayEndpointResolver<Option<ShareGatewayEndpoint>> & OptionResolver<ShareGatewayEndpoint>, ShareGatewayEndpointResolver<Collection<int, ShareGatewayEndpoint>> & CollectionResolver<ShareGatewayEndpoint>, ShareGatewayEndpointResolver<LengthAwarePaginator<int, ShareGatewayEndpoint>> & PaginatorResolver<ShareGatewayEndpoint>>
     */
    protected static function scopeNewestRunningFor(string $configurationId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->ofConfiguration($configurationId)
            ->stillRunning()
            ->newestVersionFirst());
    }
}
