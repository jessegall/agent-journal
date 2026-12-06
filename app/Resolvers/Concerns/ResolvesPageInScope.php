<?php

declare(strict_types=1);

namespace App\Resolvers\Concerns;

use App\Resolvers\Contracts\SubjectResolver;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\RecordScope;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * The read pageInScope() of a subject makes: one page of the records of the scope, in its order.
 *
 * @template M of Model
 *
 * @phpstan-require-implements SubjectResolver<M>
 *
 * @phpstan-require-extends ModelResolver
 */
trait ResolvesPageInScope
{
    /**
     * The read pageInScope() makes: what it reads from the subject's query.
     *
     * @param  (callable(JournalBuilder<M>): mixed) | RecordScope<M>  $scope
     * @return Closure(JournalBuilder<M>): LengthAwarePaginator<int, M>
     */
    private static function pageInScopeReader(RecordPage $page, callable|RecordScope $scope): Closure
    {
        // @phpstan-ignore return.type (a closure in a trait cannot type its builder with the subject's model)
        return static fn (JournalBuilder $query) => $page->read(self::scopedQuery($query, $scope));
    }
}
