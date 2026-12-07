<?php

declare(strict_types=1);

namespace App\Resolvers\Agents;

use App\Agents\Models\StackMeasurementLog;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The StackMeasurementLog records a caller may read: every method reads within them. Its own makers go here; the
 * standard ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, StackMeasurementLog>
 *
 * @method StackMeasurementLogResolver<StackMeasurementLog> one(string $id)
 * @method StackMeasurementLogResolver<Option<StackMeasurementLog>> option(string $id)
 * @method StackMeasurementLogResolver collection(string ...$ids)
 * @method StackMeasurementLogResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection ofStacks(list $ids)
 *
 * @phpstan-method StackMeasurementLogResolver<Collection<int, StackMeasurementLog>> collection(string ...$ids)
 * @phpstan-method StackMeasurementLogResolver<LengthAwarePaginator<int, StackMeasurementLog>> paginator(RecordPage $page, string ...$ids)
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
