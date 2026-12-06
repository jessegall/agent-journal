<?php

declare(strict_types=1);

namespace App\Resolvers\Contracts;

use App\Support\Resolver\CollectionResolver;
use Illuminate\Database\Eloquent\Model;

/**
 * A subject that resolves every record of the ids, in key order; a missing one is refused by name.
 *
 * @template M of Model
 */
interface ResolvesManyById
{
    /**
     * @return CollectionResolver<M>
     */
    public static function manyById(string ...$ids): CollectionResolver;
}
