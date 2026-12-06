<?php

declare(strict_types=1);

namespace App\Resolvers\Concerns;

use App\Resolvers\Contracts\SubjectResolver;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\RecordScope;
use App\Support\Resolver\ModelResolver;
use Closure;
use Illuminate\Database\Eloquent\Model;
use PhpOption\Option;

/**
 * The read optionalInScope() of a subject makes: the first record of the scope, or none.
 *
 * @template M of Model
 *
 * @phpstan-require-implements SubjectResolver<M>
 *
 * @phpstan-require-extends ModelResolver
 */
trait ResolvesOptionalInScope
{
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
