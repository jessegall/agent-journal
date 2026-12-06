<?php

declare(strict_types=1);

namespace App\Resolvers\Concerns;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\ModelResolver;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * The default manyById() of a subject: every record of the ids, in key order; a missing one is refused by name.
 *
 * @template M of Model
 * @template Result of ModelResolver<Collection<int, M>>&CollectionResolver<M>
 *
 * @phpstan-require-implements \App\Resolvers\Contracts\ResolvesManyById<M>
 *
 * @phpstan-require-extends ModelResolver
 */
trait ResolvesManyById
{
    /**
     * @return Result
     */
    public static function manyById(string ...$ids): ModelResolver&CollectionResolver
    {
        return self::makeCollection(self::manyByIdReader(array_values($ids)));
    }

    /**
     * The read manyById() makes: what it reads from the subject's query.
     *
     * @param  list<string>  $ids
     * @return Closure(JournalBuilder<M>): Collection<int, M>
     */
    private static function manyByIdReader(array $ids): Closure
    {
        // @phpstan-ignore return.type (a closure in a trait cannot type its builder with the subject's model)
        return static fn (JournalBuilder $query): Collection => self::requireAll($query, $ids);
    }
}
