<?php

declare(strict_types=1);

namespace Domain\Problems\Resolvers\Concerns;

use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use Domain\Problems\Models\Problem;
use Domain\Problems\Resolvers\ProblemResolver;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The reads by id of ProblemResolver, typed for the editor and PHPStan: each names what resolve() gives after it.
 */
trait ProblemResolverIdeSupport
{
    /**
     * @return class-string<Problem>
     */
    public static function modelClass(): string
    {
        return Problem::class;
    }

    /**
     * The Problem of the id; a missing one is refused by name.
     *
     * @return ProblemResolver<Problem>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The Problem of the id, or none.
     *
     * @return ProblemResolver<Option<Problem>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every Problem of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return ProblemResolver<Collection<int, Problem>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }
}
