<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing\Concerns;

use App\Resolvers\Sharing\ShareResolver;
use App\Sharing\Models\Share;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The reads by id of ShareResolver, typed for the editor and PHPStan: each names what resolve() gives after it.
 */
trait ShareResolverIdeSupport
{
    /**
     * @return class-string<Share>
     */
    public static function modelClass(): string
    {
        return Share::class;
    }

    /**
     * The Share of the id; a missing one is refused by name.
     *
     * @return ShareResolver<Share>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The Share of the id, or none.
     *
     * @return ShareResolver<Option<Share>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every Share of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return ShareResolver<Collection<int, Share>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }
}
