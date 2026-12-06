<?php

declare(strict_types=1);

namespace App\Resolvers\Concerns;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\PaginationResolver;
use App\Support\Resolver\RecordPage;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * The default pageById() of a subject: one page of the records of the ids; a missing one is refused by name.
 *
 * @template M of Model
 * @template Result of ModelResolver<LengthAwarePaginator<int, M>>&PaginationResolver<M>
 *
 * @phpstan-require-implements \App\Resolvers\Contracts\ResolvesPageById<M>
 *
 * @phpstan-require-extends ModelResolver
 */
trait ResolvesPageById
{
    /**
     * @return Result
     */
    public static function pageById(RecordPage $page, string ...$ids): ModelResolver&PaginationResolver
    {
        return self::makePagination(self::pageByIdReader($page, array_values($ids)));
    }

    /**
     * The read pageById() makes: what it reads from the subject's query.
     *
     * @param  list<string>  $ids
     * @return Closure(JournalBuilder<M>): LengthAwarePaginator<int, M>
     */
    private static function pageByIdReader(RecordPage $page, array $ids): Closure
    {
        // @phpstan-ignore return.type (a closure in a trait cannot type its builder with the subject's model)
        return static fn (JournalBuilder $query): LengthAwarePaginator => $page->slice(self::requireAll($query, $ids));
    }
}
