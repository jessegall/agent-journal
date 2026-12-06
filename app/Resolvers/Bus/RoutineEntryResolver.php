<?php

declare(strict_types=1);

namespace App\Resolvers\Bus;

use App\Bus\Routines\Models\RoutineEntry;
use App\Support\Resolver\ModelResolver;

/**
 * @template T = mixed
 *
 * @extends ModelResolver<T, RoutineEntry>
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
