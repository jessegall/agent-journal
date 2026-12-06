<?php

declare(strict_types=1);

namespace App\Resolvers\Contracts;

use App\Support\Resolver\RecordResolver;
use Illuminate\Database\Eloquent\Model;

/**
 * A subject that resolves the record of the id; a missing one is refused by name.
 *
 * @template M of Model
 */
interface ResolvesOneById
{
    /**
     * @return RecordResolver<M>
     */
    public static function oneById(string $id): RecordResolver;
}
