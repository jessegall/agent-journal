<?php

declare(strict_types=1);

namespace App\Resolvers\Concerns;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordResolver;
use Closure;
use Illuminate\Database\Eloquent\Model;

/**
 * The default oneById() of a subject: the record of the id; a missing one is refused by name.
 *
 * @template M of Model
 * @template Result of ModelResolver<M>&RecordResolver<M>
 *
 * @phpstan-require-implements \App\Resolvers\Contracts\ResolvesOneById<M>
 *
 * @phpstan-require-extends ModelResolver
 */
trait ResolvesOneById
{
    /**
     * @return Result
     */
    public static function oneById(string $id): ModelResolver&RecordResolver
    {
        return self::makeRecord(self::oneByIdReader($id));
    }

    /**
     * The read oneById() makes: what it reads from the subject's query.
     *
     * @return Closure(JournalBuilder<M>): M
     */
    private static function oneByIdReader(string $id): Closure
    {
        $missing = static::missing($id);

        // @phpstan-ignore return.type (a closure in a trait cannot type its builder with the subject's model)
        return static fn (JournalBuilder $query): Model => $query->whereKey($id)->option()->getOrThrow($missing);
    }
}
