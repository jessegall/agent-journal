<?php

declare(strict_types=1);

namespace Domain\Chat\Resolvers;

use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use Domain\Chat\Models\ProcessCard;
use Domain\Chat\Resolvers\Scopes\ProcessCardResolverScopes;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ProcessCard records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ProcessCard>
 */
class ProcessCardResolver extends ModelResolver
{
    use ProcessCardResolverScopes;

    /**
     * @return class-string<ProcessCard>
     */
    public static function modelClass(): string
    {
        return ProcessCard::class;
    }

    /**
     * The ProcessCard of the id; a missing one is refused by name.
     *
     * @return ProcessCardResolver<ProcessCard>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The ProcessCard of the id, or none.
     *
     * @return ProcessCardResolver<Option<ProcessCard>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every ProcessCard of the ids, in key order; a missing one is refused by name.
     *
     * @return ProcessCardResolver<Collection<int, ProcessCard>>
     */
    public static function collection(string ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }
}
