<?php

declare(strict_types=1);

namespace App\Resolvers\Access\Concerns;

use App\Access\Models\PermissionRevocation;
use App\Resolvers\Access\PermissionRevocationResolver;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The reads by id of PermissionRevocationResolver, typed for the editor and PHPStan: each names what resolve() gives after it.
 */
trait PermissionRevocationResolverIdeSupport
{
    /**
     * @return class-string<PermissionRevocation>
     */
    public static function modelClass(): string
    {
        return PermissionRevocation::class;
    }

    /**
     * The PermissionRevocation of the id; a missing one is refused by name.
     *
     * @return PermissionRevocationResolver<PermissionRevocation>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The PermissionRevocation of the id, or none.
     *
     * @return PermissionRevocationResolver<Option<PermissionRevocation>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every PermissionRevocation of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return PermissionRevocationResolver<Collection<int, PermissionRevocation>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }
}
