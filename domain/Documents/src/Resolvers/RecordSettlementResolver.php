<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Documents\Models\RecordSettlement;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The RecordSettlement records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, RecordSettlement>
 *
 * @method RecordSettlementResolver<RecordSettlement> one(string $id)
 * @method RecordSettlementResolver<Option<RecordSettlement>> option(string $id)
 * @method RecordSettlementResolver collection(string ...$ids)
 * @method RecordSettlementResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection onRecord(string $type, string $id)
 *
 * @phpstan-method RecordSettlementResolver<Collection<int, RecordSettlement>> collection(string ...$ids)
 * @phpstan-method RecordSettlementResolver<LengthAwarePaginator<int, RecordSettlement>> paginator(RecordPage $page, string ...$ids)
 */
class RecordSettlementResolver extends ModelResolver
{
    /**
     * @return class-string<RecordSettlement>
     */
    public static function modelClass(): string
    {
        return RecordSettlement::class;
    }

    /**
     * The record's settlements, in their order.
     *
     * @return ScopedRecordSelection<RecordSettlement>
     */
    protected static function scopeOnRecord(string $type, string $id): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->onRecord($type, $id));
    }
}
