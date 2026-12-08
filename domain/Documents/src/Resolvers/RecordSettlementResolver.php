<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Documents\Models\RecordSettlement;
use Domain\Documents\Resolvers\Scopes\RecordSettlementResolverScopes;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The RecordSettlement records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, RecordSettlement>
 */
class RecordSettlementResolver extends ModelResolver
{
    use RecordSettlementResolverScopes;

    /**
     * @return class-string<RecordSettlement>
     */
    public static function modelClass(): string
    {
        return RecordSettlement::class;
    }

    /**
     * The RecordSettlement of the id; a missing one is refused by name.
     *
     * @return RecordSettlementResolver<RecordSettlement>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The RecordSettlement of the id, or none.
     *
     * @return RecordSettlementResolver<Option<RecordSettlement>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every RecordSettlement of the ids, in key order; a missing one is refused by name.
     *
     * @return RecordSettlementResolver<Collection<int, RecordSettlement>>
     */
    public static function collection(string ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * The record's settlements, in their order.
     *
     * @return ScopedRecordSelection<RecordSettlement>
     */
    public static function onRecord(string $type, string $id): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->onRecord($type, $id));
    }
}
