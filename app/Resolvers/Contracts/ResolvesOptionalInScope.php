<?php

declare(strict_types=1);

namespace App\Resolvers\Contracts;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\RecordScope;
use Illuminate\Database\Eloquent\Model;

/**
 * A subject that resolves the first record of the scope, or none.
 *
 * @template M of Model
 */
interface ResolvesOptionalInScope
{
    /**
     * @param  (callable(JournalBuilder<M>): mixed) | RecordScope<M>  $scope
     * @return OptionResolver<M>
     */
    public static function optionalInScope(callable|RecordScope $scope): OptionResolver;
}
