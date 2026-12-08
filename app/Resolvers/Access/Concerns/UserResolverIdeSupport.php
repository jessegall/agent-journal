<?php

declare(strict_types=1);

namespace App\Resolvers\Access\Concerns;

use App\Access\Models\User;
use App\Resolvers\Access\UserResolver;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The reads by id of UserResolver, typed for the editor and PHPStan: each names what resolve() gives after it.
 */
trait UserResolverIdeSupport
{
    /**
     * @return class-string<User>
     */
    public static function modelClass(): string
    {
        return User::class;
    }

    /**
     * The User of the id; a missing one is refused by name.
     *
     * @return UserResolver<User>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The User of the id, or none.
     *
     * @return UserResolver<Option<User>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every User of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return UserResolver<Collection<int, User>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }
}
