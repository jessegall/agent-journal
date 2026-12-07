<?php

declare(strict_types=1);

namespace Domain\Chat\Resolvers;

use App\Support\Resolver\ModelResolver;
use Domain\Chat\Models\ProcessCard;

/**
 * The ProcessCard records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ProcessCard>
 */
class ProcessCardResolver extends ModelResolver
{
    /**
     * @return class-string<ProcessCard>
     */
    public static function modelClass(): string
    {
        return ProcessCard::class;
    }
}
