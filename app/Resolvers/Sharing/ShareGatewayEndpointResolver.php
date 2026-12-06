<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing;

use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Sharing\Generated\ShareGatewayEndpointResolverMakers;
use App\Sharing\Exceptions\GatewayLeaseRefused;
use App\Sharing\Models\Share;
use App\Sharing\Models\ShareGatewayConfiguration;
use App\Sharing\Models\ShareGatewayEndpoint;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\ScopedRecords;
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
 * @implements ResolvesRecordsContract<ShareGatewayEndpoint>
 *
 * @method static ScopedRecords<ShareGatewayEndpoint, ShareGatewayEndpointResolver<ShareGatewayEndpoint> & RecordResolver<ShareGatewayEndpoint>, ShareGatewayEndpointResolver<Option<ShareGatewayEndpoint>> & OptionResolver<ShareGatewayEndpoint>, ShareGatewayEndpointResolver<Collection<int, ShareGatewayEndpoint>> & CollectionResolver<ShareGatewayEndpoint>, ShareGatewayEndpointResolver<LengthAwarePaginator<int, ShareGatewayEndpoint>> & PaginatorResolver<ShareGatewayEndpoint>> runningOf(ShareGatewayConfiguration $configuration, string $runId)
 * @method static ScopedRecords<ShareGatewayEndpoint, ShareGatewayEndpointResolver<ShareGatewayEndpoint> & RecordResolver<ShareGatewayEndpoint>, ShareGatewayEndpointResolver<Option<ShareGatewayEndpoint>> & OptionResolver<ShareGatewayEndpoint>, ShareGatewayEndpointResolver<Collection<int, ShareGatewayEndpoint>> & CollectionResolver<ShareGatewayEndpoint>, ShareGatewayEndpointResolver<LengthAwarePaginator<int, ShareGatewayEndpoint>> & PaginatorResolver<ShareGatewayEndpoint>> newestRunningOf(ShareGatewayConfiguration $configuration)
 * @method static ScopedRecords<ShareGatewayEndpoint, ShareGatewayEndpointResolver<ShareGatewayEndpoint> & RecordResolver<ShareGatewayEndpoint>, ShareGatewayEndpointResolver<Option<ShareGatewayEndpoint>> & OptionResolver<ShareGatewayEndpoint>, ShareGatewayEndpointResolver<Collection<int, ShareGatewayEndpoint>> & CollectionResolver<ShareGatewayEndpoint>, ShareGatewayEndpointResolver<LengthAwarePaginator<int, ShareGatewayEndpoint>> & PaginatorResolver<ShareGatewayEndpoint>> runningOfOtherRuns(string $runId)
 * @method static ScopedRecords<ShareGatewayEndpoint, ShareGatewayEndpointResolver<ShareGatewayEndpoint> & RecordResolver<ShareGatewayEndpoint>, ShareGatewayEndpointResolver<Option<ShareGatewayEndpoint>> & OptionResolver<ShareGatewayEndpoint>, ShareGatewayEndpointResolver<Collection<int, ShareGatewayEndpoint>> & CollectionResolver<ShareGatewayEndpoint>, ShareGatewayEndpointResolver<LengthAwarePaginator<int, ShareGatewayEndpoint>> & PaginatorResolver<ShareGatewayEndpoint>> openOfRun(string $runId)
 * @method static ScopedRecords<ShareGatewayEndpoint, ShareGatewayEndpointResolver<ShareGatewayEndpoint> & RecordResolver<ShareGatewayEndpoint>, ShareGatewayEndpointResolver<Option<ShareGatewayEndpoint>> & OptionResolver<ShareGatewayEndpoint>, ShareGatewayEndpointResolver<Collection<int, ShareGatewayEndpoint>> & CollectionResolver<ShareGatewayEndpoint>, ShareGatewayEndpointResolver<LengthAwarePaginator<int, ShareGatewayEndpoint>> & PaginatorResolver<ShareGatewayEndpoint>> heldBy(string $configurationId, int $version, string $runId)
 * @method static ScopedRecords<ShareGatewayEndpoint, ShareGatewayEndpointResolver<ShareGatewayEndpoint> & RecordResolver<ShareGatewayEndpoint>, ShareGatewayEndpointResolver<Option<ShareGatewayEndpoint>> & OptionResolver<ShareGatewayEndpoint>, ShareGatewayEndpointResolver<Collection<int, ShareGatewayEndpoint>> & CollectionResolver<ShareGatewayEndpoint>, ShareGatewayEndpointResolver<LengthAwarePaginator<int, ShareGatewayEndpoint>> & PaginatorResolver<ShareGatewayEndpoint>> newestRunningOf(string $configurationId)
 */
class ShareGatewayEndpointResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use ShareGatewayEndpointResolverMakers<T>
     */
    use ShareGatewayEndpointResolverMakers;

    /**
     * The run's running endpoint of the configuration, newest version first and locked, if it has one.
     *
     * @return ScopedRecords<ShareGatewayEndpoint, ShareGatewayEndpointResolver<ShareGatewayEndpoint> & RecordResolver<ShareGatewayEndpoint>, ShareGatewayEndpointResolver<Option<ShareGatewayEndpoint>> & OptionResolver<ShareGatewayEndpoint>, ShareGatewayEndpointResolver<Collection<int, ShareGatewayEndpoint>> & CollectionResolver<ShareGatewayEndpoint>, ShareGatewayEndpointResolver<LengthAwarePaginator<int, ShareGatewayEndpoint>> & PaginatorResolver<ShareGatewayEndpoint>>
     */
    protected static function scopeRunningOf(ShareGatewayConfiguration $configuration, string $runId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofConfiguration($configuration->id)->ofRun($runId)->stillRunning()
            ->newestVersionFirst());
    }

    /**
     * The newest opening or open endpoint version of the configuration, under any run, if it has one.
     *
     * @return ScopedRecords<ShareGatewayEndpoint, ShareGatewayEndpointResolver<ShareGatewayEndpoint> & RecordResolver<ShareGatewayEndpoint>, ShareGatewayEndpointResolver<Option<ShareGatewayEndpoint>> & OptionResolver<ShareGatewayEndpoint>, ShareGatewayEndpointResolver<Collection<int, ShareGatewayEndpoint>> & CollectionResolver<ShareGatewayEndpoint>, ShareGatewayEndpointResolver<LengthAwarePaginator<int, ShareGatewayEndpoint>> & PaginatorResolver<ShareGatewayEndpoint>>
     */
    protected static function scopeNewestRunningOf(ShareGatewayConfiguration $configuration): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofConfiguration($configuration->id)->stillRunning()->newestVersionFirst());
    }

    /**
     * The endpoints other runs opened that still count as running, locked for a change.
     *
     * @return ScopedRecords<ShareGatewayEndpoint, ShareGatewayEndpointResolver<ShareGatewayEndpoint> & RecordResolver<ShareGatewayEndpoint>, ShareGatewayEndpointResolver<Option<ShareGatewayEndpoint>> & OptionResolver<ShareGatewayEndpoint>, ShareGatewayEndpointResolver<Collection<int, ShareGatewayEndpoint>> & CollectionResolver<ShareGatewayEndpoint>, ShareGatewayEndpointResolver<LengthAwarePaginator<int, ShareGatewayEndpoint>> & PaginatorResolver<ShareGatewayEndpoint>>
     */
    protected static function scopeRunningOfOtherRuns(string $runId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->notOfRun($runId)->stillRunning());
    }

    /**
     * The run's open endpoints, whose health its supervisor checks.
     *
     * @return ScopedRecords<ShareGatewayEndpoint, ShareGatewayEndpointResolver<ShareGatewayEndpoint> & RecordResolver<ShareGatewayEndpoint>, ShareGatewayEndpointResolver<Option<ShareGatewayEndpoint>> & OptionResolver<ShareGatewayEndpoint>, ShareGatewayEndpointResolver<Collection<int, ShareGatewayEndpoint>> & CollectionResolver<ShareGatewayEndpoint>, ShareGatewayEndpointResolver<LengthAwarePaginator<int, ShareGatewayEndpoint>> & PaginatorResolver<ShareGatewayEndpoint>>
     */
    protected static function scopeOpenOfRun(string $runId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofRun($runId)->open()->oldestFirst()->limit(Share::LIVE_LIMIT));
    }

    /**
     * The endpoint version of the configuration, locked, while the run holds it.
     *
     * @return ScopedRecords<ShareGatewayEndpoint, ShareGatewayEndpointResolver<ShareGatewayEndpoint> & RecordResolver<ShareGatewayEndpoint>, ShareGatewayEndpointResolver<Option<ShareGatewayEndpoint>> & OptionResolver<ShareGatewayEndpoint>, ShareGatewayEndpointResolver<Collection<int, ShareGatewayEndpoint>> & CollectionResolver<ShareGatewayEndpoint>, ShareGatewayEndpointResolver<LengthAwarePaginator<int, ShareGatewayEndpoint>> & PaginatorResolver<ShareGatewayEndpoint>>
     */
    protected static function scopeHeldBy(string $configurationId, int $version, string $runId): ScopedRecords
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
    public static function hasAnyRunningOf(ShareGatewayConfiguration $configuration): self
    {
        return new self(static fn (JournalBuilder $query) => self::readHasAnyRunningOf($query, $configuration));
    }

    /**
     * @param  JournalBuilder<ShareGatewayEndpoint>  $query
     */
    private static function readHasAnyRunningOf(JournalBuilder $query, ShareGatewayConfiguration $configuration): bool
    {
        return $query->ofConfiguration($configuration->id)->stillRunning()->exists();
    }

    /**
     * The number the configuration's next endpoint takes.
     *
     * @return ShareGatewayEndpointResolver<int>
     */
    public static function nextVersionOf(ShareGatewayConfiguration $configuration): self
    {
        return new self(static fn (JournalBuilder $query) => self::readNextVersionOf($query, $configuration));
    }

    /**
     * @param  JournalBuilder<ShareGatewayEndpoint>  $query
     */
    private static function readNextVersionOf(JournalBuilder $query, ShareGatewayConfiguration $configuration): int
    {
        return (int) $query->ofConfiguration($configuration->id)->max('endpoint_version') + 1;
    }

    /**
     * The revision's running endpoints, the newest version first.
     *
     * @return ScopedRecords<ShareGatewayEndpoint, ShareGatewayEndpointResolver<ShareGatewayEndpoint> & RecordResolver<ShareGatewayEndpoint>, ShareGatewayEndpointResolver<Option<ShareGatewayEndpoint>> & OptionResolver<ShareGatewayEndpoint>, ShareGatewayEndpointResolver<Collection<int, ShareGatewayEndpoint>> & CollectionResolver<ShareGatewayEndpoint>, ShareGatewayEndpointResolver<LengthAwarePaginator<int, ShareGatewayEndpoint>> & PaginatorResolver<ShareGatewayEndpoint>>
     */
    protected static function scopeNewestRunningOf(string $configurationId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofConfiguration($configurationId)->stillRunning()->newestVersionFirst());
    }
}
