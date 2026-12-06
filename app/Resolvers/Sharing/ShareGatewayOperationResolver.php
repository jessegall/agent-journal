<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing;

use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Sharing\Generated\ShareGatewayOperationResolverMakers;
use App\Sharing\Enums\GatewayOperationType;
use App\Sharing\Exceptions\GatewayLeaseRefused;
use App\Sharing\Models\ShareGatewayOperation;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecords;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ShareGatewayOperation records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in ShareGatewayOperationResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<ShareGatewayOperation>
 *
 * @method static ShareGatewayOperationResolver<ShareGatewayOperation> & RecordResolver<ShareGatewayOperation> oneById(string $id)
 * @method static ShareGatewayOperationResolver<Option<ShareGatewayOperation>> & OptionResolver<ShareGatewayOperation> optionalById(string $id)
 * @method static ShareGatewayOperationResolver<Collection<int, ShareGatewayOperation>> & CollectionResolver<ShareGatewayOperation> manyById(string ...$ids)
 * @method static ShareGatewayOperationResolver<LengthAwarePaginator<int, ShareGatewayOperation>> & PaginatorResolver<ShareGatewayOperation> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecords<ShareGatewayOperation, ShareGatewayOperationResolver<ShareGatewayOperation> & RecordResolver<ShareGatewayOperation>, ShareGatewayOperationResolver<Option<ShareGatewayOperation>> & OptionResolver<ShareGatewayOperation>, ShareGatewayOperationResolver<Collection<int, ShareGatewayOperation>> & CollectionResolver<ShareGatewayOperation>, ShareGatewayOperationResolver<LengthAwarePaginator<int, ShareGatewayOperation>> & PaginatorResolver<ShareGatewayOperation>> unfinishedOpensOf(string $configurationId)
 * @method static ScopedRecords<ShareGatewayOperation, ShareGatewayOperationResolver<ShareGatewayOperation> & RecordResolver<ShareGatewayOperation>, ShareGatewayOperationResolver<Option<ShareGatewayOperation>> & OptionResolver<ShareGatewayOperation>, ShareGatewayOperationResolver<Collection<int, ShareGatewayOperation>> & CollectionResolver<ShareGatewayOperation>, ShareGatewayOperationResolver<LengthAwarePaginator<int, ShareGatewayOperation>> & PaginatorResolver<ShareGatewayOperation>> unfinishedClaimedByOtherThan(string $runId)
 * @method static ScopedRecords<ShareGatewayOperation, ShareGatewayOperationResolver<ShareGatewayOperation> & RecordResolver<ShareGatewayOperation>, ShareGatewayOperationResolver<Option<ShareGatewayOperation>> & OptionResolver<ShareGatewayOperation>, ShareGatewayOperationResolver<Collection<int, ShareGatewayOperation>> & CollectionResolver<ShareGatewayOperation>, ShareGatewayOperationResolver<LengthAwarePaginator<int, ShareGatewayOperation>> & PaginatorResolver<ShareGatewayOperation>> of(string $id)
 * @method static ShareGatewayOperationResolver<Option<string>> nextClaimable()
 * @method static ShareGatewayOperationResolver<list<string>> configurationsWaitingToOpen(list<string> $ids)
 */
class ShareGatewayOperationResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use ShareGatewayOperationResolverMakers<T>
     */
    use ShareGatewayOperationResolverMakers;

    /**
     * The unfinished requests to open the configuration's endpoint, locked for a change.
     *
     * @return ScopedRecords<ShareGatewayOperation, ShareGatewayOperationResolver<ShareGatewayOperation> & RecordResolver<ShareGatewayOperation>, ShareGatewayOperationResolver<Option<ShareGatewayOperation>> & OptionResolver<ShareGatewayOperation>, ShareGatewayOperationResolver<Collection<int, ShareGatewayOperation>> & CollectionResolver<ShareGatewayOperation>, ShareGatewayOperationResolver<LengthAwarePaginator<int, ShareGatewayOperation>> & PaginatorResolver<ShareGatewayOperation>>
     */
    protected static function scopeUnfinishedOpensOf(string $configurationId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->unfinished()
            ->ofConfiguration($configurationId)
            ->ofType(GatewayOperationType::Open));
    }

    /**
     * The unfinished operations another run holds, locked for a change.
     *
     * @return ScopedRecords<ShareGatewayOperation, ShareGatewayOperationResolver<ShareGatewayOperation> & RecordResolver<ShareGatewayOperation>, ShareGatewayOperationResolver<Option<ShareGatewayOperation>> & OptionResolver<ShareGatewayOperation>, ShareGatewayOperationResolver<Collection<int, ShareGatewayOperation>> & CollectionResolver<ShareGatewayOperation>, ShareGatewayOperationResolver<LengthAwarePaginator<int, ShareGatewayOperation>> & PaginatorResolver<ShareGatewayOperation>>
     */
    protected static function scopeUnfinishedClaimedByOtherThan(string $runId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->unfinished()->claimedByOtherThan($runId));
    }

    /**
     * The operation of this id, read without a lock to learn which configuration to lock first.
     *
     * @return ScopedRecords<ShareGatewayOperation, ShareGatewayOperationResolver<ShareGatewayOperation> & RecordResolver<ShareGatewayOperation>, ShareGatewayOperationResolver<Option<ShareGatewayOperation>> & OptionResolver<ShareGatewayOperation>, ShareGatewayOperationResolver<Collection<int, ShareGatewayOperation>> & CollectionResolver<ShareGatewayOperation>, ShareGatewayOperationResolver<LengthAwarePaginator<int, ShareGatewayOperation>> & PaginatorResolver<ShareGatewayOperation>>
     */
    protected static function scopeOf(string $id): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($id))
            ->refusing(GatewayLeaseRefused::forOperation($id));
    }

    /**
     * The id of the oldest operation no run holds now: never claimed, or claimed under a lease that ran out without an
     * outcome.
     *
     * @return ShareGatewayOperationResolver<Option<string>>
     */
    protected static function scopeNextClaimable(): self
    {
        return new self(static fn (JournalBuilder $query) => self::readNextClaimable($query));
    }

    /**
     * @param  JournalBuilder<ShareGatewayOperation>  $query
     * @return Option<string>
     */
    private static function readNextClaimable(JournalBuilder $query): Option
    {
        $shareGatewayOperationValue = $query->claimable()->oldestFirst()->value('id');

        return Option::fromValue($shareGatewayOperationValue)->map(strval(...));
    }

    /**
     * Which of these configurations already have an open waiting, by configuration id.
     *
     * @param  list<string>  $ids
     * @return ShareGatewayOperationResolver<list<string>>
     */
    protected static function scopeConfigurationsWaitingToOpen(array $ids): self
    {
        return new self(static fn (JournalBuilder $query) => self::readConfigurationsWaitingToOpen($query, $ids));
    }

    /**
     * @param  JournalBuilder<ShareGatewayOperation>  $query
     * @param  list<string>  $ids
     * @return list<string>
     */
    private static function readConfigurationsWaitingToOpen(JournalBuilder $query, array $ids): array
    {
        $configurationIds = $query
            ->unfinished()
            ->ofConfigurations($ids)
            ->ofType(GatewayOperationType::Open)
            ->pluck('share_gateway_configuration_id')
            ->all();

        $unique = array_unique($configurationIds);

        return array_values($unique);
    }
}
