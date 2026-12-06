<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing;

use App\Resolvers\Contracts\TargetResolver;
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
use App\Support\Resolver\ScopedRecordSelection;
use Exception;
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
 * @implements TargetResolver<ShareGatewayOperation>
 *
 * @method ShareGatewayOperationResolver oneById(string $id)
 * @method ShareGatewayOperationResolver optionalById(string $id)
 * @method ShareGatewayOperationResolver manyById(string ...$ids)
 * @method ShareGatewayOperationResolver pageById(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection unfinishedOpensFor(string $configurationId)
 * @method ScopedRecordSelection unfinishedClaimedByOtherThan(string $runId)
 * @method ShareGatewayOperationResolver nextClaimable()
 * @method ShareGatewayOperationResolver configurationsWaitingToOpen(list $ids)
 */
class ShareGatewayOperationResolver extends ModelResolver implements TargetResolver
{
    /**
     * @use ShareGatewayOperationResolverMakers<T>
     */
    use ShareGatewayOperationResolverMakers;

    /**
     * The unfinished requests to open the configuration's endpoint, locked for a change.
     *
     * @return ScopedRecordSelection<ShareGatewayOperation, ShareGatewayOperationResolver<ShareGatewayOperation> & RecordResolver<ShareGatewayOperation>, ShareGatewayOperationResolver<Option<ShareGatewayOperation>> & OptionResolver<ShareGatewayOperation>, ShareGatewayOperationResolver<Collection<int, ShareGatewayOperation>> & CollectionResolver<ShareGatewayOperation>, ShareGatewayOperationResolver<LengthAwarePaginator<int, ShareGatewayOperation>> & PaginatorResolver<ShareGatewayOperation>>
     */
    protected static function scopeUnfinishedOpensFor(string $configurationId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->unfinished()
            ->ofConfiguration($configurationId)
            ->ofType(GatewayOperationType::Open));
    }

    /**
     * The unfinished operations another run holds, locked for a change.
     *
     * @return ScopedRecordSelection<ShareGatewayOperation, ShareGatewayOperationResolver<ShareGatewayOperation> & RecordResolver<ShareGatewayOperation>, ShareGatewayOperationResolver<Option<ShareGatewayOperation>> & OptionResolver<ShareGatewayOperation>, ShareGatewayOperationResolver<Collection<int, ShareGatewayOperation>> & CollectionResolver<ShareGatewayOperation>, ShareGatewayOperationResolver<LengthAwarePaginator<int, ShareGatewayOperation>> & PaginatorResolver<ShareGatewayOperation>>
     */
    protected static function scopeUnfinishedClaimedByOtherThan(string $runId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->unfinished()->claimedByOtherThan($runId));
    }

    /**
     * The id of the oldest operation no run holds now: never claimed, or claimed under a lease that ran out without an
     * outcome.
     *
     * @return ShareGatewayOperationResolver<Option<string>>
     */
    protected static function scopeNextClaimable(): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readNextClaimable($query));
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
        return self::reading(static fn (JournalBuilder $query) => self::readConfigurationsWaitingToOpen($query, $ids));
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

    protected static function missing(string $id): Exception
    {
        return GatewayLeaseRefused::forOperation($id);
    }
}
