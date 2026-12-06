<?php

declare(strict_types=1);

namespace App\Resolvers\Contracts;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\RecordScope;
use Illuminate\Database\Eloquent\Model;

/**
 * A subject that resolves the first record of the scope; an empty scope is refused by name.
 *
 * @template M of Model
 */
interface ResolvesOneInScope
{
    /**
     * @param  (callable(JournalBuilder<M>): mixed) | RecordScope<M>  $scope
     * @return RecordResolver<M>
     */
    public static function oneInScope(callable|RecordScope $scope): RecordResolver;
}
