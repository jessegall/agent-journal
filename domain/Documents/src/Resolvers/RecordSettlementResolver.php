<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers;

use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\ScopedRecords;
use Domain\Documents\Models\RecordSettlement;
use Domain\Documents\Resolvers\Generated\RecordSettlementResolverMakers;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The RecordSettlement records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in RecordSettlementResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<RecordSettlement>
 *
 * @method static ScopedRecords<RecordSettlement, RecordSettlementResolver<RecordSettlement> & RecordResolver<RecordSettlement>, RecordSettlementResolver<Option<RecordSettlement>> & OptionResolver<RecordSettlement>, RecordSettlementResolver<Collection<int, RecordSettlement>> & CollectionResolver<RecordSettlement>, RecordSettlementResolver<LengthAwarePaginator<int, RecordSettlement>> & PaginatorResolver<RecordSettlement>> onRecord(string $type, string $id)
 */
class RecordSettlementResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use RecordSettlementResolverMakers<T>
     */
    use RecordSettlementResolverMakers;

    /**
     * The record's settlements, in their order.
     *
     * @return ScopedRecords<RecordSettlement, RecordSettlementResolver<RecordSettlement> & RecordResolver<RecordSettlement>, RecordSettlementResolver<Option<RecordSettlement>> & OptionResolver<RecordSettlement>, RecordSettlementResolver<Collection<int, RecordSettlement>> & CollectionResolver<RecordSettlement>, RecordSettlementResolver<LengthAwarePaginator<int, RecordSettlement>> & PaginatorResolver<RecordSettlement>>
     */
    protected static function scopeOnRecord(string $type, string $id): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->onRecord($type, $id));
    }
}
