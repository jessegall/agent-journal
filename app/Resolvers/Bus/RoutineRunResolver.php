<?php

declare(strict_types=1);

namespace App\Resolvers\Bus;

use App\Bus\Routines\Models\RoutineRun;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * @template T = mixed
 *
 * @extends ModelResolver<T, RoutineRun>
 *
 * @method RoutineRunResolver<RoutineRun> one(string $id)
 * @method RoutineRunResolver<Option<RoutineRun>> option(string $id)
 * @method RoutineRunResolver collection(string ...$ids)
 * @method RoutineRunResolver paginator(RecordPage $page, string ...$ids)
 *
 * @phpstan-method RoutineRunResolver<Collection<int, RoutineRun>> collection(string ...$ids)
 * @phpstan-method RoutineRunResolver<LengthAwarePaginator<int, RoutineRun>> paginator(RecordPage $page, string ...$ids)
 */
final class RoutineRunResolver extends ModelResolver
{
    /**
     * @return class-string<RoutineRun>
     */
    public static function modelClass(): string
    {
        return RoutineRun::class;
    }
}
