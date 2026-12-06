<?php

declare(strict_types=1);

namespace App\Resolvers\Concerns;

use App\Resolvers\Contracts\SubjectResolver;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\RecordScope;
use App\Support\Resolver\ModelResolver;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * The read manyInScope() of a subject makes: every record of the scope, in its order.
 *
 * @template M of Model
 *
 * @phpstan-require-implements SubjectResolver<M>
 *
 * @phpstan-require-extends ModelResolver
 */
trait ResolvesManyInScope
{
    /**
     * The read manyInScope() makes: what it reads from the subject's query.
     *
     * @param  (callable(JournalBuilder<M>): mixed) | RecordScope<M>  $scope
     * @return Closure(JournalBuilder<M>): Collection<int, M>
     */
    private static function manyInScopeReader(callable|RecordScope $scope): Closure
    {
        // @phpstan-ignore return.type (a closure in a trait cannot type its builder with the subject's model)
        return static fn (JournalBuilder $query): Collection => self::scopedQuery($query, $scope)->get()->toBase();
    }
}
