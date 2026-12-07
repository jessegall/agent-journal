<?php

declare(strict_types=1);

namespace App\Resolvers\Bus;

use App\Bus\Routines\Models\RoutineUpdate;
use App\Support\Resolver\ModelResolver;

/**
 * @template T = mixed
 *
 * @extends ModelResolver<T, RoutineUpdate>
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
