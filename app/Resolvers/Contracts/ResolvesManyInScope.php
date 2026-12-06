<?php

declare(strict_types=1);

namespace App\Resolvers\Contracts;

use App\Support\Eloquent\JournalBuilder;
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
     * @param  (callable(JournalBuilder<M>): mixed) | RecordScope<M>  $scope
     * @return CollectionResolver<M>
     */
    public static function manyInScope(callable|RecordScope $scope): CollectionResolver;
}
