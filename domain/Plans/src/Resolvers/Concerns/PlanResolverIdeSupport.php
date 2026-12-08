<?php

declare(strict_types=1);

namespace Domain\Plans\Resolvers\Concerns;

use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resolvers\PlanResolver;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The reads by id of PlanResolver, typed for the editor and PHPStan: each names what resolve() gives after it.
 */
trait PlanResolverIdeSupport
{
    /**
     * @return class-string<Plan>
     */
    public static function modelClass(): string
    {
        return Plan::class;
    }

    /**
     * The Plan of the id; a missing one is refused by name.
     *
     * @return PlanResolver<Plan>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The Plan of the id, or none.
     *
     * @return PlanResolver<Option<Plan>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every Plan of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return PlanResolver<Collection<int, Plan>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }
}
