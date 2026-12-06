<?php

declare(strict_types=1);

namespace App\Resolvers\Concerns;

use App\Resolvers\Contracts\SubjectResolver;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * The read manyById() of a subject makes: every record of the ids, in key order; a missing one is refused by name.
 *
 * @template M of Model
 *
 * @phpstan-require-implements SubjectResolver<M>
 *
 * @phpstan-require-extends ModelResolver
 */
trait ResolvesManyById
{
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
