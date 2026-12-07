<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing;

use App\Sharing\Enums\GatewayOperationType;
use App\Sharing\Exceptions\GatewayLeaseRefused;
use App\Sharing\Models\ShareGatewayOperation;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Exception;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ShareGatewayOperation records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ShareGatewayOperation>
 *
 * @method ShareGatewayOperationResolver one(string $id)
 * @method ShareGatewayOperationResolver option(string $id)
 * @method ShareGatewayOperationResolver collection(string ...$ids)
 * @method ShareGatewayOperationResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection unfinishedOpensFor(string $configurationId)
 * @method ScopedRecordSelection unfinishedClaimedByOtherThan(string $runId)
 * @method ShareGatewayOperationResolver nextClaimable()
 * @method ShareGatewayOperationResolver configurationsWaitingToOpen(list $ids)
 */
class ShareGatewayOperationResolver extends ModelResolver
{
    /**
     * @return class-string<ShareGatewayOperation>
     */
    public static function modelClass(): string
    {
        return ShareGatewayOperation::class;
    }

    /**
     * The unfinished requests to open the configuration's endpoint, locked for a change.
     *
     * @return ScopedRecordSelection<ShareGatewayOperation>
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
     * @return ScopedRecordSelection<ShareGatewayOperation>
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
