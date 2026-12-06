<?php

declare(strict_types=1);

namespace App\Resolvers\Concerns;

use App\Resolvers\Contracts\SubjectResolver;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use Closure;
use Illuminate\Database\Eloquent\Model;
use PhpOption\Option;

/**
 * The read optionalById() of a subject makes: the record of the id, or none.
 *
 * @template M of Model
 *
 * @phpstan-require-implements SubjectResolver<M>
 *
 * @phpstan-require-extends ModelResolver
 */
trait ResolvesOptionalById
{
    /**
     * The read optionalById() makes: what it reads from the subject's query.
     *
     * @return Closure(JournalBuilder<M>): Option<M>
     */
    private static function optionalByIdReader(string $id): Closure
    {
        // @phpstan-ignore return.type (a closure in a trait cannot type its builder with the subject's model)
        return static fn (JournalBuilder $query): Option => $query->whereKey(strtolower($id))->option();
    }
}
