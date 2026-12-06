<?php

declare(strict_types=1);

namespace App\Resolvers\Concerns;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\RecordScope;
use Closure;
use Illuminate\Database\Eloquent\Model;
use PhpOption\Option;

/**
 * The default optionalInScope() of a subject: the first record of the scope, or none.
 *
 * @template M of Model
 * @template Result of ModelResolver<Option<M>>&OptionResolver<M>
 *
 * @phpstan-require-implements \App\Resolvers\Contracts\ResolvesOptionalInScope<M>
 *
 * @phpstan-require-extends ModelResolver
 */
trait ResolvesOptionalInScope
{
    /**
     * @param  (callable(JournalBuilder<M>): mixed) | RecordScope<M>  $scope
     * @return Result
     */
    public static function optionalInScope(callable|RecordScope $scope): ModelResolver&OptionResolver
    {

        return self::makeOption(self::optionalInScopeReader($scope));
    }

    /**
     * The read optionalInScope() makes: what it reads from the subject's query.
     *
     * @param  (callable(JournalBuilder<M>): mixed) | RecordScope<M>  $scope
     * @return Closure(JournalBuilder<M>): Option<M>
     */
    private static function optionalInScopeReader(callable|RecordScope $scope): Closure
    {
        // @phpstan-ignore return.type (a closure in a trait cannot type its builder with the subject's model)
        return static fn (JournalBuilder $query): Option => self::scopedQuery($query, $scope)->option();
    }
}
