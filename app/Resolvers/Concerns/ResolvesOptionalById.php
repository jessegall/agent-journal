<?php

declare(strict_types=1);

namespace App\Resolvers\Concerns;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use Closure;
use Illuminate\Database\Eloquent\Model;
use PhpOption\Option;

/**
 * The default optionalById() of a subject: the record of the id, or none.
 *
 * @template M of Model
 * @template Result of ModelResolver<Option<M>>&OptionResolver<M>
 *
 * @phpstan-require-implements \App\Resolvers\Contracts\ResolvesOptionalById<M>
 *
 * @phpstan-require-extends ModelResolver
 */
trait ResolvesOptionalById
{
    /**
     * @return Result
     */
    public static function optionalById(string $id): ModelResolver&OptionResolver
    {
        return self::makeOption(self::optionalByIdReader($id));
    }

    /**
     * The read optionalById() makes: what it reads from the subject's query.
     *
     * @return Closure(JournalBuilder<M>): Option<M>
     */
    private static function optionalByIdReader(string $id): Closure
    {
        // @phpstan-ignore return.type (a closure in a trait cannot type its builder with the subject's model)
        return static fn (JournalBuilder $query): Option => $query->whereKey($id)->option();
    }
}
