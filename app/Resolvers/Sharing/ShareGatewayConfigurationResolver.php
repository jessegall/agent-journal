<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing;

use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Sharing\Generated\ShareGatewayConfigurationResolverMakers;
use App\Sharing\Exceptions\ShareGatewayUnavailable;
use App\Sharing\Models\ShareGatewayConfiguration;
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
 * The ShareGatewayConfiguration records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in ShareGatewayConfigurationResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<ShareGatewayConfiguration>
 *
 * @method static ShareGatewayConfigurationResolver<ShareGatewayConfiguration> & RecordResolver<ShareGatewayConfiguration> oneById(string $id)
 * @method static ShareGatewayConfigurationResolver<Option<ShareGatewayConfiguration>> & OptionResolver<ShareGatewayConfiguration> optionalById(string $id)
 * @method static ShareGatewayConfigurationResolver<Collection<int, ShareGatewayConfiguration>> & CollectionResolver<ShareGatewayConfiguration> manyById(string ...$ids)
 * @method static ShareGatewayConfigurationResolver<LengthAwarePaginator<int, ShareGatewayConfiguration>> & PaginatorResolver<ShareGatewayConfiguration> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecordSelection<ShareGatewayConfiguration, ShareGatewayConfigurationResolver<ShareGatewayConfiguration> & RecordResolver<ShareGatewayConfiguration>, ShareGatewayConfigurationResolver<Option<ShareGatewayConfiguration>> & OptionResolver<ShareGatewayConfiguration>, ShareGatewayConfigurationResolver<Collection<int, ShareGatewayConfiguration>> & CollectionResolver<ShareGatewayConfiguration>, ShareGatewayConfigurationResolver<LengthAwarePaginator<int, ShareGatewayConfiguration>> & PaginatorResolver<ShareGatewayConfiguration>> enabledWithId(string $configurationId)
 * @method static ScopedRecordSelection<ShareGatewayConfiguration, ShareGatewayConfigurationResolver<ShareGatewayConfiguration> & RecordResolver<ShareGatewayConfiguration>, ShareGatewayConfigurationResolver<Option<ShareGatewayConfiguration>> & OptionResolver<ShareGatewayConfiguration>, ShareGatewayConfigurationResolver<Collection<int, ShareGatewayConfiguration>> & CollectionResolver<ShareGatewayConfiguration>, ShareGatewayConfigurationResolver<LengthAwarePaginator<int, ShareGatewayConfiguration>> & PaginatorResolver<ShareGatewayConfiguration>> defaultsOtherThan(string $configurationId)
 * @method static ScopedRecordSelection<ShareGatewayConfiguration, ShareGatewayConfigurationResolver<ShareGatewayConfiguration> & RecordResolver<ShareGatewayConfiguration>, ShareGatewayConfigurationResolver<Option<ShareGatewayConfiguration>> & OptionResolver<ShareGatewayConfiguration>, ShareGatewayConfigurationResolver<Collection<int, ShareGatewayConfiguration>> & CollectionResolver<ShareGatewayConfiguration>, ShareGatewayConfigurationResolver<LengthAwarePaginator<int, ShareGatewayConfiguration>> & PaginatorResolver<ShareGatewayConfiguration>> allById(list<string> $ids)
 * @method static ScopedRecordSelection<ShareGatewayConfiguration, ShareGatewayConfigurationResolver<ShareGatewayConfiguration> & RecordResolver<ShareGatewayConfiguration>, ShareGatewayConfigurationResolver<Option<ShareGatewayConfiguration>> & OptionResolver<ShareGatewayConfiguration>, ShareGatewayConfigurationResolver<Collection<int, ShareGatewayConfiguration>> & CollectionResolver<ShareGatewayConfiguration>, ShareGatewayConfigurationResolver<LengthAwarePaginator<int, ShareGatewayConfiguration>> & PaginatorResolver<ShareGatewayConfiguration>> usableDefault()
 * @method static ShareGatewayConfigurationResolver<list<ShareGatewayConfiguration>> allRevisions()
 * @method static ShareGatewayConfigurationResolver<array<string, string>> gatewayKeysFor(list<string> $ids)
 * @method static ShareGatewayConfigurationResolver<int> nextVersionFor(string $gatewayKey)
 * @method static ShareGatewayConfigurationResolver<string> gatewayKeyFor(string $configurationId)
 */
class ShareGatewayConfigurationResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use ShareGatewayConfigurationResolverMakers<T>
     */
    use ShareGatewayConfigurationResolverMakers;

    /**
     * The enabled configuration of this id.
     *
     * @return ScopedRecordSelection<ShareGatewayConfiguration, ShareGatewayConfigurationResolver<ShareGatewayConfiguration> & RecordResolver<ShareGatewayConfiguration>, ShareGatewayConfigurationResolver<Option<ShareGatewayConfiguration>> & OptionResolver<ShareGatewayConfiguration>, ShareGatewayConfigurationResolver<Collection<int, ShareGatewayConfiguration>> & CollectionResolver<ShareGatewayConfiguration>, ShareGatewayConfigurationResolver<LengthAwarePaginator<int, ShareGatewayConfiguration>> & PaginatorResolver<ShareGatewayConfiguration>>
     */
    protected static function scopeEnabledWithId(string $configurationId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->enabled()
            ->whereKey($configurationId))
            ->refusing(ShareGatewayUnavailable::forConfiguration($configurationId));
    }

    /**
     * The configurations marked default other than the one given, locked for a change.
     *
     * @return ScopedRecordSelection<ShareGatewayConfiguration, ShareGatewayConfigurationResolver<ShareGatewayConfiguration> & RecordResolver<ShareGatewayConfiguration>, ShareGatewayConfigurationResolver<Option<ShareGatewayConfiguration>> & OptionResolver<ShareGatewayConfiguration>, ShareGatewayConfigurationResolver<Collection<int, ShareGatewayConfiguration>> & CollectionResolver<ShareGatewayConfiguration>, ShareGatewayConfigurationResolver<LengthAwarePaginator<int, ShareGatewayConfiguration>> & PaginatorResolver<ShareGatewayConfiguration>>
     */
    protected static function scopeDefaultsOtherThan(string $configurationId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->markedDefault()->whereKeyNot($configurationId));
    }

    /**
     * The configurations of these ids, locked together in id order, so two runs take their locks in the same order.
     *
     * @param  list<string>  $ids
     * @return ScopedRecordSelection<ShareGatewayConfiguration, ShareGatewayConfigurationResolver<ShareGatewayConfiguration> & RecordResolver<ShareGatewayConfiguration>, ShareGatewayConfigurationResolver<Option<ShareGatewayConfiguration>> & OptionResolver<ShareGatewayConfiguration>, ShareGatewayConfigurationResolver<Collection<int, ShareGatewayConfiguration>> & CollectionResolver<ShareGatewayConfiguration>, ShareGatewayConfigurationResolver<LengthAwarePaginator<int, ShareGatewayConfiguration>> & PaginatorResolver<ShareGatewayConfiguration>>
     */
    protected static function scopeAllById(array $ids): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->whereKey($ids)
            ->oldestFirst());
    }

    /**
     * The enabled configuration the owner made the default.
     *
     * @return ScopedRecordSelection<ShareGatewayConfiguration, ShareGatewayConfigurationResolver<ShareGatewayConfiguration> & RecordResolver<ShareGatewayConfiguration>, ShareGatewayConfigurationResolver<Option<ShareGatewayConfiguration>> & OptionResolver<ShareGatewayConfiguration>, ShareGatewayConfigurationResolver<Collection<int, ShareGatewayConfiguration>> & CollectionResolver<ShareGatewayConfiguration>, ShareGatewayConfigurationResolver<LengthAwarePaginator<int, ShareGatewayConfiguration>> & PaginatorResolver<ShareGatewayConfiguration>>
     */
    protected static function scopeUsableDefault(): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->enabled()->markedDefault())
            ->refusing(ShareGatewayUnavailable::noDefault());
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
