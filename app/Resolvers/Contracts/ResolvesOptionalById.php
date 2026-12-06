<?php

declare(strict_types=1);

namespace App\Resolvers\Contracts;

use App\Support\Resolver\OptionResolver;
use Illuminate\Database\Eloquent\Model;

/**
 * A subject that resolves the record of the id, or none.
 *
 * @template M of Model
 */
interface ResolvesOptionalById
{
    /**
     * @return OptionResolver<M>
     */
    public static function optionalById(string $id): OptionResolver;
}
