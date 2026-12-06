<?php

declare(strict_types=1);

namespace App\Resolvers\Concerns;

use App\Resolvers\Contracts\SubjectResolver;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use Closure;
use Illuminate\Database\Eloquent\Model;

/**
 * The read oneById() of a subject makes: the record of the id; a missing one is refused by name.
 *
 * @template M of Model
 *
 * @phpstan-require-implements SubjectResolver<M>
 *
 * @phpstan-require-extends ModelResolver
 */
trait ResolvesOneById
{
    /**
     * The read oneById() makes: what it reads from the subject's query.
     *
     * @return Closure(JournalBuilder<M>): M
     */
    private static function oneByIdReader(string $id): Closure
    {
        $missing = static::missing($id);

        // @phpstan-ignore return.type (a closure in a trait cannot type its builder with the subject's model)
        return static fn (JournalBuilder $query): Model => $query->whereKey(strtolower($id))->option()->getOrThrow($missing);
    }
}
