<?php

declare(strict_types=1);

namespace App\Resolvers\Bus;

use App\Bus\Routines\Models\RoutineCommandReceipt;
use App\Support\Resolver\ModelResolver;

/**
 * @template T = mixed
 *
 * @extends ModelResolver<T, RoutineCommandReceipt>
 */
final class RoutineCommandReceiptResolver extends ModelResolver
{
    /**
     * @return class-string<RoutineCommandReceipt>
     */
    public static function modelClass(): string
    {
        return RoutineCommandReceipt::class;
    }
}
