<?php

declare(strict_types=1);

namespace Domain\Plans\Resolvers\Concerns;

use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use Domain\Plans\Models\Phase;
use Domain\Plans\Resolvers\PhaseResolver;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The reads by id of PhaseResolver, typed for the editor and PHPStan: each names what resolve() gives after it.
 */
trait PhaseResolverIdeSupport
{
    /**
     * @return class-string<Phase>
     */
    public static function modelClass(): string
    {
        return Phase::class;
    }

    /**
     * The Phase of the id; a missing one is refused by name.
     *
     * @return PhaseResolver<Phase>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The Phase of the id, or none.
     *
     * @return PhaseResolver<Option<Phase>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every Phase of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return PhaseResolver<Collection<int, Phase>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }
}
