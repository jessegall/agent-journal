<?php

declare(strict_types=1);

namespace App\Resolvers\Concerns;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\RecordScope;
use Closure;
use Illuminate\Database\Eloquent\Model;

/**
 * The default oneInScope() of a subject: the first record of the scope; an empty scope is refused by name.
 *
 * @template M of Model
 * @template Result of ModelResolver<M>&RecordResolver<M>
 *
 * @phpstan-require-implements \App\Resolvers\Contracts\ResolvesOneInScope<M>
 *
 * @phpstan-require-extends ModelResolver
 */
trait ResolvesOneInScope
{
    /**
     * @param  RecordScope<M>  $scope
     * @return Result
     */
    public static function oneInScope(RecordScope $scope): ModelResolver&RecordResolver
    {
        self::assertScopeAccepted($scope);

        return self::makeRecord(self::oneInScopeReader($scope));
    }

    /**
     * The read oneInScope() makes: what it reads from the subject's query.
     *
     * @param  RecordScope<M>  $scope
     * @return Closure(JournalBuilder<M>): M
     */
    private static function oneInScopeReader(RecordScope $scope): Closure
    {
        $missing = static::missingInScope();

        // @phpstan-ignore return.type (a closure in a trait cannot type its builder with the subject's model)
        return static fn (JournalBuilder $query) => self::scopedQuery($query, $scope)->option()->getOrThrow($missing);
    }
}
