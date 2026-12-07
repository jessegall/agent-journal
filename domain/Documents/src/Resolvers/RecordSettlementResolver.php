<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Documents\Models\RecordSettlement;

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
    public static function onRecord(string $type, string $id): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->onRecord($type, $id));
    }
}
