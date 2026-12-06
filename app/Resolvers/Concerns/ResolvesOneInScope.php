<?php

declare(strict_types=1);

namespace App\Resolvers\Concerns;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordScope;
use App\Support\Resolver\RefusingScope;
use Closure;
use Illuminate\Database\Eloquent\Model;

/**
 * The read oneInScope() of a subject makes: the first record of the scope; an empty scope is refused by name.
 *
 * @template M of Model
 *
 * @phpstan-require-implements \App\Resolvers\Contracts\ResolvesOneInScope<M>
 *
 * @phpstan-require-extends ModelResolver
 */
trait ResolvesOneInScope
{
    /**
     * The read oneInScope() makes: what it reads from the subject's query.
     *
     * @param  (callable(JournalBuilder<M>): mixed) | RecordScope<M>  $scope
     * @return Closure(JournalBuilder<M>): M
     */
    private static function oneInScopeReader(callable|RecordScope $scope): Closure
    {
        $missing = $scope instanceof RefusingScope ? $scope->missing() : static::missingInScope();

        // @phpstan-ignore return.type (a closure in a trait cannot type its builder with the subject's model)
        return static fn (JournalBuilder $query) => self::scopedQuery($query, $scope)->option()->getOrThrow($missing);
    }
}
