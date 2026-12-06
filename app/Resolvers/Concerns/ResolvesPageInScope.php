<?php

declare(strict_types=1);

namespace App\Resolvers\Concerns;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\PaginationResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\RecordScope;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * The default pageInScope() of a subject: one page of the records of the scope, in its order.
 *
 * @template M of Model
 * @template Result of ModelResolver<LengthAwarePaginator<int, M>>&PaginationResolver<M>
 *
 * @phpstan-require-implements \App\Resolvers\Contracts\ResolvesPageInScope<M>
 *
 * @phpstan-require-extends ModelResolver
 */
trait ResolvesPageInScope
{
    /**
     * @param  RecordScope<M>  $scope
     * @return Result
     */
    public static function pageInScope(RecordScope $scope, RecordPage $page): ModelResolver&PaginationResolver
    {
        self::assertScopeAccepted($scope);

        return self::makePagination(self::pageInScopeReader($scope, $page));
    }

    /**
     * The read pageInScope() makes: what it reads from the subject's query.
     *
     * @param  RecordScope<M>  $scope
     * @return Closure(JournalBuilder<M>): LengthAwarePaginator<int, M>
     */
    private static function pageInScopeReader(RecordScope $scope, RecordPage $page): Closure
    {
        // @phpstan-ignore return.type (a closure in a trait cannot type its builder with the subject's model)
        return static fn (JournalBuilder $query) => $page->read(self::scopedQuery($query, $scope));
    }
}
