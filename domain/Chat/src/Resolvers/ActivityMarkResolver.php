<?php

declare(strict_types=1);

namespace Domain\Chat\Resolvers;

use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use Domain\Chat\Models\ActivityMark;
use Domain\Chat\Resolvers\Scopes\ActivityMarkResolverScopes;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ActivityMark records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ActivityMark>
 */
class ActivityMarkResolver extends ModelResolver
{
    use ActivityMarkResolverScopes;

    /**
     * @return class-string<ActivityMark>
     */
    public static function modelClass(): string
    {
        return ActivityMark::class;
    }

    /**
     * The ActivityMark of the id; a missing one is refused by name.
     *
     * @return ActivityMarkResolver<ActivityMark>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The ActivityMark of the id, or none.
     *
     * @return ActivityMarkResolver<Option<ActivityMark>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every ActivityMark of the ids, in key order; a missing one is refused by name.
     *
     * @return ActivityMarkResolver<Collection<int, ActivityMark>>
     */
    public static function collection(string ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }
}
