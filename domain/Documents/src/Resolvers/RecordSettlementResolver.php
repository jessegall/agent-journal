<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers;

use App\Resolvers\Contracts\SubjectResolver;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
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
 * @implements SubjectResolver<RecordSettlement>
 *
 * @method static RecordSettlementResolver<RecordSettlement> & RecordResolver<RecordSettlement> oneById(string $id)
 * @method static RecordSettlementResolver<Option<RecordSettlement>> & OptionResolver<RecordSettlement> optionalById(string $id)
 * @method static RecordSettlementResolver<Collection<int, RecordSettlement>> & CollectionResolver<RecordSettlement> manyById(string ...$ids)
 * @method static RecordSettlementResolver<LengthAwarePaginator<int, RecordSettlement>> & PaginatorResolver<RecordSettlement> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecordSelection<RecordSettlement, RecordSettlementResolver<RecordSettlement> & RecordResolver<RecordSettlement>, RecordSettlementResolver<Option<RecordSettlement>> & OptionResolver<RecordSettlement>, RecordSettlementResolver<Collection<int, RecordSettlement>> & CollectionResolver<RecordSettlement>, RecordSettlementResolver<LengthAwarePaginator<int, RecordSettlement>> & PaginatorResolver<RecordSettlement>> onRecord(string $type, string $id)
 */
class RecordSettlementResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use RecordSettlementResolverMakers<T>
     */
    use RecordSettlementResolverMakers;

    /**
     * The record's settlements, in their order.
     *
     * @return ScopedRecordSelection<RecordSettlement, RecordSettlementResolver<RecordSettlement> & RecordResolver<RecordSettlement>, RecordSettlementResolver<Option<RecordSettlement>> & OptionResolver<RecordSettlement>, RecordSettlementResolver<Collection<int, RecordSettlement>> & CollectionResolver<RecordSettlement>, RecordSettlementResolver<LengthAwarePaginator<int, RecordSettlement>> & PaginatorResolver<RecordSettlement>>
     */
    protected static function scopeOnRecord(string $type, string $id): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->onRecord($type, $id));
    }
}
