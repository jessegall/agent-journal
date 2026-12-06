<?php

declare(strict_types=1);

namespace App\Resolvers\Contracts;

use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\RecordScope;
use Illuminate\Database\Eloquent\Model;

/**
 * A subject that resolves every record of the scope, in its order.
 *
 * @template M of Model
 */
interface ResolvesManyInScope
{
    /**
     * @param  RecordScope<M>  $scope
     * @return CollectionResolver<M>
     */
    public static function manyInScope(RecordScope $scope): CollectionResolver;
}
