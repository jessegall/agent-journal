<?php

declare(strict_types=1);

namespace App\Resolvers\Bus;

use App\Bus\Routines\Models\RoutineEntry;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * @template T = mixed
 *
 * @extends ModelResolver<T, RoutineEntry>
 *
 * @method RoutineEntryResolver<RoutineEntry> one(string $id)
 * @method RoutineEntryResolver<Option<RoutineEntry>> option(string $id)
 * @method RoutineEntryResolver collection(string ...$ids)
 * @method RoutineEntryResolver paginator(RecordPage $page, string ...$ids)
 *
 * @phpstan-method RoutineEntryResolver<Collection<int, RoutineEntry>> collection(string ...$ids)
 * @phpstan-method RoutineEntryResolver<LengthAwarePaginator<int, RoutineEntry>> paginator(RecordPage $page, string ...$ids)
 */
final class RoutineEntryResolver extends ModelResolver
{
    /**
     * @return class-string<RoutineEntry>
     */
    public static function modelClass(): string
    {
        return RoutineEntry::class;
    }
}
