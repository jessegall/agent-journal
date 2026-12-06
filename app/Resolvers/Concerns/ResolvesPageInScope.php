<?php

declare(strict_types=1);

namespace App\Resolvers\Concerns;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\RecordScope;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * The default pageInScope() of a subject: one page of the records of the scope, in its order.
 *
 * @template M of Model
 * @template Result of ModelResolver<LengthAwarePaginator<int, M>>&PaginatorResolver<M>
 *
 * @phpstan-require-implements \App\Resolvers\Contracts\ResolvesPageInScope<M>
 *
 * @phpstan-require-extends ModelResolver
 */
trait ResolvesPageInScope
{
    /**
     * @param  (callable(JournalBuilder<M>): mixed) | RecordScope<M>  $scope
     * @return Result
     */
    public static function pageInScope(RecordPage $page, callable|RecordScope $scope): ModelResolver&PaginatorResolver
    {

        return self::makePaginator(self::pageInScopeReader($page, $scope));
    }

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
