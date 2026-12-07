<?php

declare(strict_types=1);

namespace App\Resolvers\Bus;

use App\Bus\Routines\Models\RoutineRun;
use App\Support\Resolver\ModelResolver;

/**
 * @template T = mixed
 *
 * @extends ModelResolver<T, RoutineRun>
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
