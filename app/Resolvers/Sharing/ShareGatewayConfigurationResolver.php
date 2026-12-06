<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing;

use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Sharing\Generated\ShareGatewayConfigurationResolverMakers;
use App\Sharing\Exceptions\ShareGatewayUnavailable;
use App\Sharing\Models\ShareGatewayConfiguration;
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
 * The ShareGatewayConfiguration records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in ShareGatewayConfigurationResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<ShareGatewayConfiguration>
 *
 * @method static ScopedRecords<ShareGatewayConfiguration, ShareGatewayConfigurationResolver<ShareGatewayConfiguration> & RecordResolver<ShareGatewayConfiguration>, ShareGatewayConfigurationResolver<Option<ShareGatewayConfiguration>> & OptionResolver<ShareGatewayConfiguration>, ShareGatewayConfigurationResolver<Collection<int, ShareGatewayConfiguration>> & CollectionResolver<ShareGatewayConfiguration>, ShareGatewayConfigurationResolver<LengthAwarePaginator<int, ShareGatewayConfiguration>> & PaginatorResolver<ShareGatewayConfiguration>> usable(string $configurationId)
 * @method static ScopedRecords<ShareGatewayConfiguration, ShareGatewayConfigurationResolver<ShareGatewayConfiguration> & RecordResolver<ShareGatewayConfiguration>, ShareGatewayConfigurationResolver<Option<ShareGatewayConfiguration>> & OptionResolver<ShareGatewayConfiguration>, ShareGatewayConfigurationResolver<Collection<int, ShareGatewayConfiguration>> & CollectionResolver<ShareGatewayConfiguration>, ShareGatewayConfigurationResolver<LengthAwarePaginator<int, ShareGatewayConfiguration>> & PaginatorResolver<ShareGatewayConfiguration>> defaultsOtherThan(string $configurationId)
 * @method static ScopedRecords<ShareGatewayConfiguration, ShareGatewayConfigurationResolver<ShareGatewayConfiguration> & RecordResolver<ShareGatewayConfiguration>, ShareGatewayConfigurationResolver<Option<ShareGatewayConfiguration>> & OptionResolver<ShareGatewayConfiguration>, ShareGatewayConfigurationResolver<Collection<int, ShareGatewayConfiguration>> & CollectionResolver<ShareGatewayConfiguration>, ShareGatewayConfigurationResolver<LengthAwarePaginator<int, ShareGatewayConfiguration>> & PaginatorResolver<ShareGatewayConfiguration>> allById(list<string> $ids)
 * @method static ScopedRecords<ShareGatewayConfiguration, ShareGatewayConfigurationResolver<ShareGatewayConfiguration> & RecordResolver<ShareGatewayConfiguration>, ShareGatewayConfigurationResolver<Option<ShareGatewayConfiguration>> & OptionResolver<ShareGatewayConfiguration>, ShareGatewayConfigurationResolver<Collection<int, ShareGatewayConfiguration>> & CollectionResolver<ShareGatewayConfiguration>, ShareGatewayConfigurationResolver<LengthAwarePaginator<int, ShareGatewayConfiguration>> & PaginatorResolver<ShareGatewayConfiguration>> usableDefault()
 */
class ShareGatewayConfigurationResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use ShareGatewayConfigurationResolverMakers<T>
     */
    use ShareGatewayConfigurationResolverMakers;

    /**
     * The enabled configuration of this id.
     *
     * @return ScopedRecords<ShareGatewayConfiguration, ShareGatewayConfigurationResolver<ShareGatewayConfiguration> & RecordResolver<ShareGatewayConfiguration>, ShareGatewayConfigurationResolver<Option<ShareGatewayConfiguration>> & OptionResolver<ShareGatewayConfiguration>, ShareGatewayConfigurationResolver<Collection<int, ShareGatewayConfiguration>> & CollectionResolver<ShareGatewayConfiguration>, ShareGatewayConfigurationResolver<LengthAwarePaginator<int, ShareGatewayConfiguration>> & PaginatorResolver<ShareGatewayConfiguration>>
     */
    protected static function scopeUsable(string $configurationId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->enabled()
            ->whereKey($configurationId))
            ->refusing(ShareGatewayUnavailable::forConfiguration($configurationId));
    }

    /**
     * The configurations marked default other than the one given, locked for a change.
     *
     * @return ScopedRecords<ShareGatewayConfiguration, ShareGatewayConfigurationResolver<ShareGatewayConfiguration> & RecordResolver<ShareGatewayConfiguration>, ShareGatewayConfigurationResolver<Option<ShareGatewayConfiguration>> & OptionResolver<ShareGatewayConfiguration>, ShareGatewayConfigurationResolver<Collection<int, ShareGatewayConfiguration>> & CollectionResolver<ShareGatewayConfiguration>, ShareGatewayConfigurationResolver<LengthAwarePaginator<int, ShareGatewayConfiguration>> & PaginatorResolver<ShareGatewayConfiguration>>
     */
    protected static function scopeDefaultsOtherThan(string $configurationId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->markedDefault()->whereKeyNot($configurationId));
    }

    /**
     * The configurations of these ids, locked together in id order, so two runs take their locks in the same order.
     *
     * @param  list<string>  $ids
     * @return ScopedRecords<ShareGatewayConfiguration, ShareGatewayConfigurationResolver<ShareGatewayConfiguration> & RecordResolver<ShareGatewayConfiguration>, ShareGatewayConfigurationResolver<Option<ShareGatewayConfiguration>> & OptionResolver<ShareGatewayConfiguration>, ShareGatewayConfigurationResolver<Collection<int, ShareGatewayConfiguration>> & CollectionResolver<ShareGatewayConfiguration>, ShareGatewayConfigurationResolver<LengthAwarePaginator<int, ShareGatewayConfiguration>> & PaginatorResolver<ShareGatewayConfiguration>>
     */
    protected static function scopeAllById(array $ids): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->whereKey($ids)
            ->oldestFirst());
    }

    /**
     * The enabled configuration the owner made the default.
     *
     * @return ScopedRecords<ShareGatewayConfiguration, ShareGatewayConfigurationResolver<ShareGatewayConfiguration> & RecordResolver<ShareGatewayConfiguration>, ShareGatewayConfigurationResolver<Option<ShareGatewayConfiguration>> & OptionResolver<ShareGatewayConfiguration>, ShareGatewayConfigurationResolver<Collection<int, ShareGatewayConfiguration>> & CollectionResolver<ShareGatewayConfiguration>, ShareGatewayConfigurationResolver<LengthAwarePaginator<int, ShareGatewayConfiguration>> & PaginatorResolver<ShareGatewayConfiguration>>
     */
    protected static function scopeUsableDefault(): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->enabled()->markedDefault())
            ->refusing(ShareGatewayUnavailable::noDefault());
    }

    /**
     * Every gateway revision, newest first, for the owner's gateway settings.
     *
     * @return ShareGatewayConfigurationResolver<list<ShareGatewayConfiguration>>
     */
    public static function allRevisions(): self
    {
        return new self(static fn (JournalBuilder $query) => self::readAllRevisions($query));
    }

    /**
     * @param  JournalBuilder<ShareGatewayConfiguration>  $query
     * @return list<ShareGatewayConfiguration>
     */
    private static function readAllRevisions(JournalBuilder $query): array
    {
        return array_values(
            $query->newestFirst()
                ->get()
                ->all(),
        );
    }

    /**
     * The gateway key of each of these configurations, by configuration id.
     *
     * @param  list<string>  $ids
     * @return ShareGatewayConfigurationResolver<array<string, string>>
     */
    public static function gatewayKeysOf(array $ids): self
    {
        return new self(static fn (JournalBuilder $query) => self::readGatewayKeysOf($query, $ids));
    }

    /**
     * @param  JournalBuilder<ShareGatewayConfiguration>  $query
     * @param  list<string>  $ids
     * @return array<string, string>
     */
    private static function readGatewayKeysOf(JournalBuilder $query, array $ids): array
    {
        $gatewayKeys = $query->whereKey($ids)->pluck('gateway_key', 'id')->all();

        return array_map(strval(...), $gatewayKeys);
    }

    /**
     * The number the gateway's next settings revision takes.
     *
     * @return ShareGatewayConfigurationResolver<int>
     */
    public static function nextVersionOf(string $gatewayKey): self
    {
        return new self(static fn (JournalBuilder $query) => self::readNextVersionOf($query, $gatewayKey));
    }

    /**
     * @param  JournalBuilder<ShareGatewayConfiguration>  $query
     */
    private static function readNextVersionOf(JournalBuilder $query, string $gatewayKey): int
    {
        return (int) $query->forGateway($gatewayKey)->max('configuration_version') + 1;
    }

    /**
     * The key of the gateway this configuration uses.
     *
     * @return ShareGatewayConfigurationResolver<string>
     */
    public static function gatewayKeyOf(string $configurationId): self
    {
        return new self(static fn (JournalBuilder $query) => self::readGatewayKeyOf($query, $configurationId));
    }

    /**
     * @param  JournalBuilder<ShareGatewayConfiguration>  $query
     */
    private static function readGatewayKeyOf(JournalBuilder $query, string $configurationId): string
    {
        return $query->findOrFail($configurationId)->gateway_key;
    }
}
