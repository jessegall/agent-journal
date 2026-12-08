<?php

declare(strict_types=1);

namespace Domain\Problems\Resolvers\Concerns;

use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use Domain\Problems\Models\ProblemChange;
use Domain\Problems\Resolvers\ProblemChangeResolver;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The reads by id of ProblemChangeResolver, typed for the editor and PHPStan: each names what resolve() gives after it.
 */
trait ProblemChangeResolverIdeSupport
{
    /**
     * @return class-string<ProblemChange>
     */
    public static function modelClass(): string
    {
        return ProblemChange::class;
    }

    /**
     * The ProblemChange of the id; a missing one is refused by name.
     *
     * @return ProblemChangeResolver<ProblemChange>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The ProblemChange of the id, or none.
     *
     * @return ProblemChangeResolver<Option<ProblemChange>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every ProblemChange of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return ProblemChangeResolver<Collection<int, ProblemChange>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }
}
