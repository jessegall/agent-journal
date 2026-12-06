<?php

declare(strict_types=1);

namespace App\Resolvers\Bus;

use App\Bus\Routines\Models\RoutineAttempt;
use App\Support\Resolver\ModelResolver;

/**
 * @template T = mixed
 *
 * @extends ModelResolver<T, RoutineAttempt>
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
