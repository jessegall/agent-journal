<?php

declare(strict_types=1);

namespace App\Resolvers\Bus;

use App\Bus\Routines\Models\RoutineAttempt;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * @template T = mixed
 *
 * @extends ModelResolver<T, RoutineAttempt>
 *
 * @method RoutineAttemptResolver<RoutineAttempt> one(string $id)
 * @method RoutineAttemptResolver<Option<RoutineAttempt>> option(string $id)
 * @method RoutineAttemptResolver collection(string ...$ids)
 * @method RoutineAttemptResolver paginator(RecordPage $page, string ...$ids)
 *
 * @phpstan-method RoutineAttemptResolver<Collection<int, RoutineAttempt>> collection(string ...$ids)
 * @phpstan-method RoutineAttemptResolver<LengthAwarePaginator<int, RoutineAttempt>> paginator(RecordPage $page, string ...$ids)
 */
final class RoutineAttemptResolver extends ModelResolver
{
    /**
     * @return class-string<RoutineAttempt>
     */
    public static function modelClass(): string
    {
        return RoutineAttempt::class;
    }
}
