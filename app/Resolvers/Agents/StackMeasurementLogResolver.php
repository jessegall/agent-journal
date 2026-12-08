<?php

declare(strict_types=1);

namespace App\Resolvers\Agents;

use App\Agents\Models\StackMeasurementLog;
use App\Models\Support\JournalBuilder;
use App\Resolvers\Agents\Scopes\StackMeasurementLogResolverScopes;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The StackMeasurementLog records a caller may read: every method reads within them. Its own makers go here; the
 * standard ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, StackMeasurementLog>
 */
class StackMeasurementLogResolver extends ModelResolver
{
    use StackMeasurementLogResolverScopes;

    /**
     * @return class-string<StackMeasurementLog>
     */
    public static function modelClass(): string
    {
        return StackMeasurementLog::class;
    }

    /**
     * The StackMeasurementLog of the id; a missing one is refused by name.
     *
     * @return StackMeasurementLogResolver<StackMeasurementLog>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The StackMeasurementLog of the id, or none.
     *
     * @return StackMeasurementLogResolver<Option<StackMeasurementLog>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every StackMeasurementLog of the ids, in key order; a missing one is refused by name.
     *
     * @return StackMeasurementLogResolver<Collection<int, StackMeasurementLog>>
     */
    public static function collection(string ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * The diagnostics of these stacks, with their frame times.
     *
     * @param  list<string>  $ids
     * @return ScopedRecordSelection<StackMeasurementLog>
     */
    public static function ofStacks(array $ids): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofStacks($ids)->with('frameTimes'));
    }
}
