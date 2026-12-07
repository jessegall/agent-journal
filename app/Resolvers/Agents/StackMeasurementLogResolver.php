<?php

declare(strict_types=1);

namespace App\Resolvers\Agents;

use App\Agents\Models\StackMeasurementLog;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;

/**
 * The StackMeasurementLog records a caller may read: every method reads within them. Its own makers go here; the
 * standard ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, StackMeasurementLog>
 *
 * @method StackMeasurementLogResolver one(string $id)
 * @method StackMeasurementLogResolver option(string $id)
 * @method StackMeasurementLogResolver collection(string ...$ids)
 * @method StackMeasurementLogResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection ofStacks(list $stackIds)
 */
class StackMeasurementLogResolver extends ModelResolver
{
    /**
     * @return class-string<StackMeasurementLog>
     */
    public static function modelClass(): string
    {
        return StackMeasurementLog::class;
    }

    /**
     * The diagnostics of these stacks, with their frame times.
     *
     * @param  list<string>  $ids
     * @return ScopedRecordSelection<StackMeasurementLog>
     */
    protected static function scopeOfStacks(array $ids): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofStacks($ids)->with('frameTimes'));
    }
}
