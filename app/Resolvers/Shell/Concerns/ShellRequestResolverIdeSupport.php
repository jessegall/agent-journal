<?php

declare(strict_types=1);

namespace App\Resolvers\Shell\Concerns;

use App\Resolvers\Shell\ShellRequestResolver;
use App\Shell\Models\ShellRequest;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The reads by id of ShellRequestResolver, typed for the editor and PHPStan: each names what resolve() gives after it.
 */
trait ShellRequestResolverIdeSupport
{
    /**
     * @return class-string<ShellRequest>
     */
    public static function modelClass(): string
    {
        return ShellRequest::class;
    }

    /**
     * The ShellRequest of the id; a missing one is refused by name.
     *
     * @return ShellRequestResolver<ShellRequest>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The ShellRequest of the id, or none.
     *
     * @return ShellRequestResolver<Option<ShellRequest>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every ShellRequest of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return ShellRequestResolver<Collection<int, ShellRequest>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }
}
