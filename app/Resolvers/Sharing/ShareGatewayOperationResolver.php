<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing;

use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Sharing\Generated\ShareGatewayOperationResolverMakers;
use App\Sharing\Enums\GatewayOperationType;
use App\Sharing\Exceptions\GatewayLeaseRefused;
use App\Sharing\Models\ShareGatewayOperation;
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
 * The ShareGatewayOperation records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in ShareGatewayOperationResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<ShareGatewayOperation>
 *
 * @method static ScopedRecords<ShareGatewayOperation, ShareGatewayOperationResolver<ShareGatewayOperation> & RecordResolver<ShareGatewayOperation>, ShareGatewayOperationResolver<Option<ShareGatewayOperation>> & OptionResolver<ShareGatewayOperation>, ShareGatewayOperationResolver<Collection<int, ShareGatewayOperation>> & CollectionResolver<ShareGatewayOperation>, ShareGatewayOperationResolver<LengthAwarePaginator<int, ShareGatewayOperation>> & PaginatorResolver<ShareGatewayOperation>> unfinishedOpensOf(string $configurationId)
 * @method static ScopedRecords<ShareGatewayOperation, ShareGatewayOperationResolver<ShareGatewayOperation> & RecordResolver<ShareGatewayOperation>, ShareGatewayOperationResolver<Option<ShareGatewayOperation>> & OptionResolver<ShareGatewayOperation>, ShareGatewayOperationResolver<Collection<int, ShareGatewayOperation>> & CollectionResolver<ShareGatewayOperation>, ShareGatewayOperationResolver<LengthAwarePaginator<int, ShareGatewayOperation>> & PaginatorResolver<ShareGatewayOperation>> unfinishedClaimedByOtherThan(string $runId)
 * @method static ScopedRecords<ShareGatewayOperation, ShareGatewayOperationResolver<ShareGatewayOperation> & RecordResolver<ShareGatewayOperation>, ShareGatewayOperationResolver<Option<ShareGatewayOperation>> & OptionResolver<ShareGatewayOperation>, ShareGatewayOperationResolver<Collection<int, ShareGatewayOperation>> & CollectionResolver<ShareGatewayOperation>, ShareGatewayOperationResolver<LengthAwarePaginator<int, ShareGatewayOperation>> & PaginatorResolver<ShareGatewayOperation>> of(string $id)
 */
class ShareGatewayOperationResolver extends ModelResolver implements ResolvesRecordsContract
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
    public static function nextClaimable(): self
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
    public static function configurationsWaitingToOpen(array $ids): self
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
