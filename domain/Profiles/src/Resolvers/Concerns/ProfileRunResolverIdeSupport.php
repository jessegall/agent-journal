<?php

declare(strict_types=1);

namespace Domain\Profiles\Resolvers\Concerns;

use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use Domain\Profiles\Models\ProfileRun;
use Domain\Profiles\Resolvers\ProfileRunResolver;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The reads by id of ProfileRunResolver, typed for the editor and PHPStan: each names what resolve() gives after it.
 */
trait ProfileRunResolverIdeSupport
{
    /**
     * @return class-string<ProfileRun>
     */
    public static function modelClass(): string
    {
        return ProfileRun::class;
    }

    /**
     * The ProfileRun of the id; a missing one is refused by name.
     *
     * @return ProfileRunResolver<ProfileRun>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The ProfileRun of the id, or none.
     *
     * @return ProfileRunResolver<Option<ProfileRun>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every ProfileRun of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return ProfileRunResolver<Collection<int, ProfileRun>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }
}
