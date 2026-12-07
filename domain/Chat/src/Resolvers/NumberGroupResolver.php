<?php

declare(strict_types=1);

namespace Domain\Chat\Resolvers;

use App\Records\Models\NumberGroup;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;

/**
 * The NumberGroup records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, NumberGroup>
 *
 * @method NumberGroupResolver one(string $id)
 * @method NumberGroupResolver option(string $id)
 * @method NumberGroupResolver collection(string ...$ids)
 * @method NumberGroupResolver paginator(RecordPage $page, string ...$ids)
 */
class NumberGroupResolver extends ModelResolver
{
    /**
     * @return class-string<NumberGroup>
     */
    public static function modelClass(): string
    {
        return NumberGroup::class;
    }
}
