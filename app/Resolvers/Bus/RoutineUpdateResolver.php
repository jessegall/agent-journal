<?php

declare(strict_types=1);

namespace App\Resolvers\Bus;

use App\Bus\Routines\Models\RoutineUpdate;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * @template T = mixed
 *
 * @extends ModelResolver<T, RoutineUpdate>
 *
 * @method RoutineUpdateResolver<RoutineUpdate> one(string $id)
 * @method RoutineUpdateResolver<Option<RoutineUpdate>> option(string $id)
 * @method RoutineUpdateResolver collection(string ...$ids)
 * @method RoutineUpdateResolver paginator(RecordPage $page, string ...$ids)
 *
 * @phpstan-method RoutineUpdateResolver<Collection<int, RoutineUpdate>> collection(string ...$ids)
 * @phpstan-method RoutineUpdateResolver<LengthAwarePaginator<int, RoutineUpdate>> paginator(RecordPage $page, string ...$ids)
 */
final class RoutineUpdateResolver extends ModelResolver
{
    /**
     * @return class-string<RoutineUpdate>
     */
    public static function modelClass(): string
    {
        return RoutineUpdate::class;
    }
}
